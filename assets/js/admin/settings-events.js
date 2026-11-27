/**
 * Admin JS events handler
 *
 * @package    Wordpress
 * @subpackage Multiple Products to Cart for Woocommerce
 * @since      9.0.0
 */

( function ( $, window, document ) {
	class MPCAdminEventsHandler{
		constructor(){
			$( document ).ready( () => this.initEventTriggers() );
		}
		initEventTriggers(){
			$( 'input[name="wmc_redirect"]' ).on( 'click', e => this.redirectOpt( e ) );
			$( '.mpc-switch-state' ).on( 'click', e => this.toggleSwitch( e ) );
			$( '.mpcdp_submit_button' ).on( 'click', () => this.setSortedColumns() );

			$( 'button.mpc-create-grids' ).on( 'click', ( e ) => this.createGrids( e ) );
            $( 'button.mpc-delete-grids' ).on( 'click', ( e ) => this.deleteGrids( e ) );

			this.initSortables();
		}

		createGrids( e ){
			e.preventDefault();
			if( ! confirm( 'Are you sure?' ) ){
                return;
            }

            const total = $( 'input[name="grid_column_count"]' ).val();
            if( ! total || 0 === total.length ){
                return;
            }
			
			// get all active columns.
			let active = $( '.mpc-sortable-active li' );
			if( ! active || 0 === active.length ){
				active = $( '.mpc-columns-grid .mpc-sortable li' );
			}
			
			// create new grids.
			this.createNewGrids( total );

			const grids = $( '.mpc-columns-grid .mpc-sortable' );

			// restore active columns on the grids.
			let i = 0;
			while( i < active.length ) {
				for( let j = 0; j < grids.length; j++ ) { // grid index.
					const i__ = i; // by the time the delay kicks in, i changes, so this.
					setTimeout( () => $( grids[ j ] ).append( $( active[ i__ ] ) ), i__ * 300 );
					i++;
				}
			}
			
			this.initGridSortables();
        }
		createNewGrids( total ){
			const grids = $( '.mpc-columns-grid .mpc-sortable' );
			if( grids && grids.length === total ){
				return;
			}
			
			$( '.mpc-columns-grid' ).empty();
			for( let i = 0; i < total; i++ ){
				$( '.mpc-columns-grid' ).append( '<ul class="mpc-sortable"></ul>' );
			}
		}

		initGridSortables(){
            $( '.mpc-columns-grid .mpc-sortable' ).sortable( {
                connectWith: '.mpc-sortable',
            } );
        }
		deleteGrids( e ){
            e.preventDefault();
            if( ! confirm( 'Are you sure?' ) ){
                return;
            }

            this.putColsBack();
			$( '.mpc-columns-grid' ).empty();
        }
		putColsBack(){
			const target = $( '.mpc-sortable-active' ); // put it back to active list.
            const cols   = $( '.mpc-columns-grid .mpc-sortable li' );
            if( ! cols || 0 === cols.length ){
				return;
			}

			for( let i = 0; i < cols.length; i++ ){
				const i__ = i;
				setTimeout( () => target.append( $( cols[ i__ ] ) ), i__ * 300 );
			}
		}

		initSortables(){
			const lists = $( '.mpc-sortable' );
			if( ! lists || 0 === lists.length ){
				return;
			}

			lists.sortable( {
				connectWith: '.mpc-sortable',
				receive: ( e, ui ) => {
					if( this.isStone( e, ui ) ){
						$( ui.sender ).sortable( 'cancel' );
					}
				}, // which ul is receiving the item.
			} );
		}
		isStone( e, ui ){
			return ui.item[0] && $( ui.item[0] ).hasClass( 'mpc-stone-col' ) && $( e.target ).hasClass( 'mpc-sortable-inactive' );
		}

		redirectOpt( e ){
			const elm  = $( e.currentTarget );
			const wrap = elm.closest( '.mpcdp_settings_toggle' );
			wrap.find( '.mpc-followup' ).each( ( _, el ) => $( el ).hide() );

			const followup   = elm.attr( 'data-followup' );
			const followWrap = followup && followup.length > 0 ? wrap.find( `.mpc-followup-${followup}`) : null;
			if( followWrap && followWrap.length > 0 ){
				followWrap.slideToggle( 'slow' );
			}
		}
		toggleSwitch( e ) {
			const section  = $( e.currentTarget ).closest( '.mpcdp_settings_option' );
			section.find( 'input[type="checkbox"]' ).trigger( 'click' );

			section.find( '.mpc-switch .mpc-switch-state' ).each( ( _, el ) => $( el ).toggleClass( 'active', 1000 ) );
		}
		setSortedColumns() {
			const allActiveCols = $( '.mpc-sortable-active li' ).map( ( _, el ) => $( el ).data( 'meta_key' ) ).get();
			$('.mpc-sorted-cols').val( allActiveCols.join( ',' ) );
		}
	}
	new MPCAdminEventsHandler();
} )( jQuery, window, document );
