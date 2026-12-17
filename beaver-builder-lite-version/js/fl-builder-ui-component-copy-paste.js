( function( $ ) {

	/**
	 * Copy/paste for a Component instance's own settings override — kept
	 * separate from FLBuilderSettingsCopyPaste (only its clipboard storage
	 * helpers are reused) because that module's merge/import logic is a flat
	 * deep-merge built for plain nodes; instance re-keying doesn't belong in
	 * that recursion.
	 *
	 * A Component instance node has `global` (the shared template's post id)
	 * and `dynamic` (true) set. Its override lives in
	 * `settings.dynamic_node_settings`, present only on the instance's root
	 * node:
	 *
	 *   - `root.{rootNodeId}` — the root's own override. `rootNodeId` is the
	 *     root's live, per-instance node id, so it differs between instances
	 *     and must be re-keyed on paste.
	 *   - `child.{templateNodeId}` — a child module/column's override, keyed
	 *     by the *template's own* node id, not the child's live one.
	 *     FLBuilderDynamicGlobal::merge_child_settings() appends a per-render
	 *     `__hash` suffix to a child's live node id so instances sharing a
	 *     page don't collide, but the override key doesn't get that suffix —
	 *     it's read from the pre-suffix id. Every node carries
	 *     `template_node_id` untouched by the suffixing, so it's the stable
	 *     key this module reads and writes instead of the live id.
	 *
	 * Copying the instance root copies the whole instance (root plus every
	 * child override), since most of a component's visible customization
	 * lives under `child`; copying a specific child copies just that child's
	 * slice.
	 */
	FLBuilderComponentCopyPaste = {

		_isComponentNode: function( node ) {
			return !! ( node && node.global && node.dynamic && ! this._isDsBlockNode( node ) );
		},

		/**
		 * A design-system (`ds-block`) component instance stores its override
		 * as one opaque diff blob (see `ComponentInstanceSeam`/`OverrideSlot` in
		 * fl-builder-design-system-core) instead of this module's per-field
		 * root/child shape. Copying or pasting through this module would read
		 * and write that blob incorrectly, so such nodes are excluded from
		 * `_isComponentNode()` entirely — identified the same structural way the
		 * server does, by the presence of `ds_block_data` in the node's
		 * settings.
		 */
		_isDsBlockNode: function( node ) {
			const config = node && FLBuilderSettingsConfig.nodes[ node.node ];
			return !! ( config && config.settings && config.settings.ds_block_data );
		},

		/**
		 * True when nodeId is currently being edited *as the shared template
		 * itself* (e.g. via "Edit Template"), not as a page's instance of it.
		 *
		 * `FLBuilderModel::save_node_template()` sets `template_node_id` to a
		 * node's own id at template-save time, so in a direct template-editing
		 * session every node's live id equals its own `template_node_id`. On a
		 * page containing an instance, the root (and, via per-render hash
		 * suffixing, children) get different live ids. That single equality is
		 * therefore sufficient — no separate "which post is open" check needed.
		 */
		isEditingGlobalNode: function( node ) {
			return !! ( node && node.template_node_id && node.node === node.template_node_id );
		},

		/**
		 * The instance root node that owns nodeId's override slot: nodeId
		 * itself if it is the root, otherwise the nearest ancestor flagged as
		 * the component's root.
		 */
		_getInstanceRoot: function( nodeId ) {
			const getNode = FL.Builder.data.getNode;
			let node = getNode( nodeId );

			while ( node && node.node ) {
				if ( node.template_root_node ) {
					return node;
				}
				if ( ! node.parent ) {
					return null;
				}
				node = getNode( node.parent );
			}

			return null;
		},

		/**
		 * The settings blob is read from FLBuilderSettingsConfig.nodes, not
		 * FL.Builder.data.getNode(id).settings — the same source
		 * FLBuilderSettingsCopyPaste._copySettings() falls back to when the
		 * node's settings panel isn't open, kept in sync with the store on
		 * every save (see FLBuilder.js's finishSavingSettings()).
		 */
		_getDynamicNodeSettings: function( rootNodeId ) {
			const settings = FLBuilderSettingsConfig.nodes[ rootNodeId ];
			return ( settings && settings.dynamic_node_settings ) || null;
		},

		/**
		 * True whenever nodeId resolves to a component instance, whether or
		 * not it has been customized yet — an untouched instance has no
		 * `dynamic_node_settings` (see _getDynamicNodeSettings()), but that's
		 * an empty override, not a missing one. copy() treats it as such.
		 */
		canCopy: function( nodeId ) {
			const node = FL.Builder.data.getNode( nodeId );

			if ( ! this._isComponentNode( node ) ) {
				return false;
			}

			return !! this._getInstanceRoot( nodeId );
		},

		canPaste: function( nodeId ) {
			const node = FL.Builder.data.getNode( nodeId );

			if ( ! this._isComponentNode( node ) ) {
				return false;
			}

			const payload = this._getClipboardPayload();

			if ( ! payload || String( payload.templatePostId ) !== String( node.global ) ) {
				return false;
			}

			// template_root_node can be lost passing through clean_layout_data /
			// get_module, so a node can resolve to no instance root even though
			// _isComponentNode() passed — bail here rather than let paste()
			// dereference a null root.
			const root = this._getInstanceRoot( nodeId );

			if ( ! root ) {
				return false;
			}

			if ( 'instance' === payload.slot ) {
				return root.node === nodeId;
			}

			// Child overrides are keyed by the template's own node id, which
			// is identical across instances, so the target must be the exact
			// same slot.
			return node.template_node_id === payload.childId;
		},

		copy: function( nodeId ) {
			if ( ! this.canCopy( nodeId ) ) {
				return false;
			}

			const node    = FL.Builder.data.getNode( nodeId );
			const payload = this._buildCopyPayload( node );
			const wrap    = '/// {component:' + node.global + '} ' + new Date().toDateString() + ' ///';

			FLBuilderSettingsCopyPaste._setClipboard( wrap + "\n" + JSON.stringify( payload ), true );

			return true;
		},

		/**
		 * The clipboard payload for nodeId: the whole instance (root fields
		 * plus every child's) when nodeId is the instance root, or just that
		 * one child's own slice otherwise.
		 */
		_buildCopyPayload: function( node ) {
			const root    = this._getInstanceRoot( node.node );
			const dynamic = this._getDynamicNodeSettings( root.node ) || {};

			if ( node.node === root.node ) {
				return {
					templatePostId: node.global,
					slot: 'instance',
					override: ( dynamic.root && dynamic.root[ root.node ] ) || {},
					children: dynamic.child || {}
				};
			}

			return {
				templatePostId: node.global,
				slot: 'child',
				childId: node.template_node_id,
				override: ( dynamic.child && dynamic.child[ node.template_node_id ] ) || {}
			};
		},

		paste: function( nodeId ) {
			if ( ! this.canPaste( nodeId ) ) {
				return false;
			}

			const payload = this._getClipboardPayload();
			const root    = this._getInstanceRoot( nodeId );

			// canPaste() already checked this, but don't trust a caller that
			// skips it — resolving to null here would otherwise throw below.
			if ( ! root ) {
				return false;
			}

			const settings = this._buildPasteSettings( payload );

			FL.Builder.data.getLayoutActions().updateNodeSettings(
				root.node,
				settings,
				FLBuilder._saveSettingsComplete.bind( this, true )
			);

			return true;
		},

		/**
		 * A sparse settings payload holding only the copied override's
		 * fields — the shape FLBuilderDynamicGlobal::merge_settings_for_save()
		 * expects a dynamic node's settings form to submit: unprefixed keys
		 * route to the root override, `__<templateChildId>__<field>` keys
		 * route to that child's. `dynamic_node_settings` is a presence flag
		 * only — save_settings() checks isset() on it to route through the
		 * dynamic merge at all, then rebuilds the override server-side from
		 * the node's own stored data plus these fields; its value here is
		 * never read.
		 *
		 * A full settings clone would also reach the dynamic merge, but that
		 * merge treats every top-level key of what it's handed as an
		 * override field — so a full clone gets captured wholesale into the
		 * override, as if the user had just edited every field on the
		 * instance. That's the bug this sparse shape avoids.
		 *
		 * An 'instance' payload (root paste) includes every copied child's
		 * fields alongside the root's own, each under its own `__childId__`
		 * prefix, so a whole-instance copy actually reproduces the source
		 * instance's look rather than just its root-level fields.
		 *
		 * `dynamic_node_settings_replace` tells the server to drop the target's
		 * existing override for the pasted scope before applying these fields,
		 * so paste replaces rather than merges: a field the source didn't
		 * customize (and so isn't listed here) reverts to the shared template
		 * instead of surviving from whatever the target had before.
		 *
		 * A child's `connections` field is a map, not a scalar, so it can't be
		 * flattened as a plain `__childId__connections` field the way every
		 * other field is — FLBuilderDynamicGlobal::merge_settings_for_save()'s
		 * generic per-field routing would store the whole map as that field's
		 * *value* instead of merging it. Field connections instead route
		 * through `settings.connections`, the same top-level bucket a root
		 * connection already uses, with each key re-prefixed `__childId__` so
		 * the existing connections-merge block there resolves it to this
		 * child. Root connections need no such handling — `payload.override`
		 * already places them under `settings.connections` with plain keys.
		 */
		_applyChildOverrideFields: function( settings, childId, override ) {
			Object.keys( override ).forEach( field => {
				if ( 'connections' === field ) {
					settings.connections = settings.connections || {};
					Object.keys( override.connections ).forEach( subField => {
						settings.connections[ '__' + childId + '__' + subField ] = override.connections[ subField ];
					} );
					return;
				}
				settings[ '__' + childId + '__' + field ] = override[ field ];
			} );
		},

		_buildPasteSettings: function( payload ) {
			const settings = { dynamic_node_settings: '' };

			if ( 'child' === payload.slot ) {
				settings.dynamic_node_settings_replace = payload.childId;
				this._applyChildOverrideFields( settings, payload.childId, payload.override );
				return settings;
			}

			settings.dynamic_node_settings_replace = 'root';

			Object.assign( settings, payload.override );

			Object.keys( payload.children || {} ).forEach( childId => {
				this._applyChildOverrideFields( settings, childId, payload.children[ childId ] );
			} );

			return settings;
		},

		/**
		 * Reads the `{component:templatePostId}` tag off the shared clipboard
		 * and parses the JSON payload that follows it. Returns null for an
		 * empty clipboard or one holding a plain-node payload instead (the
		 * `{type:X}` tag FLBuilderSettingsCopyPaste writes never matches).
		 */
		_getClipboardPayload: function() {
			const clipboard = FLBuilderSettingsCopyPaste._getClipboard();
			const match = clipboard.match( /^\/\/\/\s*\{component:([^}]+)\}[^\n]*\n([\s\S]*)$/ );

			if ( ! match ) {
				return null;
			}

			try {
				return JSON.parse( match[ 2 ] );
			} catch ( e ) {
				return null;
			}
		}
	};

} )( jQuery );
