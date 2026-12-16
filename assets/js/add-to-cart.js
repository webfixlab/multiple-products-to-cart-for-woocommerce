/**
 * Frontend table cart events handler
 *
 * @package    Wordpress
 * @subpackage Multiple Products to Cart for Woocommerce
 * @since      9.0.0
 */

( function ( $, window, document ) {
	class MPCFrontAddToCart{
		constructor(){
			$( document ).ready( () => this.initEvents() );
		}
		initEvents(){
            window.mpcHooks.addFilter( 'mpc_row_filter', ( row ) => this.isValidRow( row ) );
            window.mpcHooks.addAction( 'mpc_validation_notice', ( isValid, wrap ) => this.addValidationNotice( isValid, wrap ) );
            window.mpcHooks.addAction( 'mpc_error_row_marker', ( row, invalidTable ) => this.errorRowMarker( row, invalidTable ) );

            window.mpcHooks.addAction( 'mpc_add_to_cart', ( cartData, wrap ) => this.addToCart( cartData, wrap ) );
            window.mpcHooks.addAction( 'mpc_update_wc_mini_cart', ( response ) => this.updateWCMiniCart( response ) );

            $( 'body' ).on( 'click', '.mpc-cart-messege', () => $( 'body' ).find('.mpc-cart-messege').remove() );

            $( 'form.mpc-cart .mpc-add-to-cart' ).on( 'click', ( e ) => this.triggerAddToCart( e ) );
            $( '.mpc-fixed-cart' ).on( 'click', ( e ) => this.triggerAddToCart( e ) );
        }
        addToCart( cart, wrap ){
            if( ! this.isValidRequest( cart, wrap ) ){
                return;
            }

            // confirmation notice to inform users what is happening in the cart.
            const msg = this.cartConfirmation( wrap, cart );
            if( msg.length > 0 && ! confirm( msg ) ){
                return;
            }

            if( 'ajax' !== mpc_frontend.redirect_url ){
                wrap.find( 'input[name="mpc_cart_data"]' ).val( JSON.stringify( cart ) );
                wrap.find( 'form.mpc-cart' ).submit();
                return;
            }

            this.sendAddToCartRequest( cart, wrap );
        }
        isValidRequest( cart, wrap ){
            // actually, mark everything.
            let isValid = false;
            wrap.find( 'tbody tr.cart_item' ).each( ( _, el ) => {
                isValid = isValid || window.mpcHooks.applyFilters( 'mpc_row_filter', $( el ) );
            } );

            window.mpcHooks.doAction( 'mpc_validation_notice', isValid, wrap );
            
            wrap.find( 'tbody tr.cart_item' ).each( ( _, el ) => {
                window.mpcHooks.doAction( 'mpc_error_row_marker', $( el ), false === isValid );
            } );
            
            return isValid;
        }
        isValidRow( row ){
            // follow hierarchy.
            const checkBox = row.find( 'input[type="checkbox"]' ); // buy checkbox.
            const qtyField = row.find( '.mpc-product-quantity input[type="number"]' ); // quantity field.

            const chkFault = checkBox.length > 0 && ! checkBox.is( ':checked' );
            const qtyFault = qtyField.length > 0 && qtyField.val() < 1;

            let attValid = true; // variable ok.
            row.find( 'select.mpc-var-att' ).each( ( _, el ) => {
                const val = $( el ).find( 'option:selected' ).val(); // selected value.
                attValid  = attValid && 0 !== val.length;
            } );

            return chkFault || qtyFault || ! attValid ? false : true;
        }
        addValidationNotice( isValid, wrap ){
            if( isValid ){
                return;
            }

            this.addNotice( `<p class="woocommerce-error">${ mpc_frontend.cart_error }</p>`, wrap );
            $( 'html, body' ).animate( { scrollTop: wrap.offset().top - 60 }, 'slow' );
            setTimeout( () => wrap.find( '.woo-notices' ).remove(), 5000 );
        }
        errorRowMarker( row, invalidTable ){
            const checkBox = row.find( 'input[type="checkbox"]' ); // buy checkbox.
            if( checkBox && checkBox.length > 0 ){
                checkBox.toggleClass( 'mpc-faulty', invalidTable && ! checkBox.is( ':checked' ) );
            }

            const qtyField = row.find( '.mpc-product-quantity input[type="number"]' ); // quantity field.
            if( qtyField && qtyField.length > 0 ){
                qtyField.toggleClass( 'mpc-faulty', invalidTable && ( 0 === qtyField.val().length || qtyField.val() < 1 ) );
            }

            row.find( 'select.mpc-var-att' ).each( ( _, el ) => {
                const val = $( el ).find( 'option:selected' ).val(); // selected value.
                $( el ).toggleClass( 'mpc-faulty', invalidTable && 0 === val.length );
            } );
        }
        addNotice( msg, wrap ){
            wrap.find( '.mpc-notice' ).remove();
            if( 'undefined' === typeof msg || 0 === msg.length ){
                return;
            }
            wrap.prepend( `<div class="woo-notices mpc-notice">${ msg }</div>` );
        }

        cartConfirmation( wrap, cart ){
            const fields = { qty: false, buy: false }; // if quantity and buy checkbox fields found on the table.
            wrap.find( 'table.mpc-wrap tr.cart_item' ).each( ( _, row ) => {
                const qtyField = $( row ).find( '.mpc-product-quantity input[type="number"]' );
                const checkBox = $( row ).find( '.mpc-product-buy input[type="checkbox"]' );
                
                if( 'outofstock' !== $( row ).attr( 'stock_status' ) ){
                    fields.qty = qtyField && qtyField.length > 0;
                    fields.buy = checkBox && checkBox.length > 0;
                }
            } );

            const total = Object.keys( cart ).length;
            const msg   = ! fields.qty || ! fields.buy ? (
                1 === total ? mpc_frontend.cart_confirm.single : (
                    ! fields.qty ? `${total}x1 ${mpc_frontend.cart_confirm.plural}` : (
                        ! fields.buy ? `${total} ${mpc_frontend.cart_confirm.plural}` : ''
                    )
                )
            ) : '';

            return msg.length > 0 ? mpc_frontend.cart_confirm.msg.replace( '%s', msg ) : '';
        }
        sendAddToCartRequest( cart, wrap ){
            $( '.mpc-cart-messege' ).empty();
            window.mpcHooks.doAction( 'mpc_spinner', 'load', wrap );
            // remove loading animation.
            $.ajax({
                method: "POST",
                url: mpc_frontend.ajaxurl,
                data: {
                    action:         'mpc_ajax_add_to_cart',
                    mpca_cart_data: cart,
                    cart_nonce:     mpc_frontend.cart_nonce
                },
                success: ( response ) => this.responseHandler( response, wrap ),
                error: ( errorThrown ) => console.log( errorThrown )
            });
        }
        responseHandler( response, wrap ){
            $( document.body ).trigger( 'updated_cart_totals' );
            window.mpcHooks.doAction( 'mpc_spinner', 'close', wrap );
            window.mpcHooks.doAction( 'mpc_update_wc_mini_cart', response );

            this.handleCartNotice( response, wrap );
        }
        updateWCMiniCart( response ){
            if ( ! response.fragments ) {
                return;
            }

            $.each( response.fragments, ( key, value ) => $( key ).replaceWith( value ) );

            const blockThemeEvent = new CustomEvent( 'wc-blocks_added_to_cart', {
                bubbles:    true,
                cancelable: true,
                detail:{
                    preserveCartData: false,
                    response: response
                }
            } );
            document.body.dispatchEvent( blockThemeEvent );
        }
        handleCartNotice( response, wrap ){
            $( 'body' ).find( '.mpc-cart-messege' ).remove();

            const msg  = response.error_message ? response.error_message : response.cart_message;
            const icon = response.error_message ? '<path d="M12 3.2c-4.8 0-8.8 3.9-8.8 8.8 0 4.8 3.9 8.8 8.8 8.8 4.8 0 8.8-3.9 8.8-8.8 0-4.8-4-8.8-8.8-8.8zm0 16c-4 0-7.2-3.3-7.2-7.2C4.8 8 8 4.8 12 4.8s7.2 3.3 7.2 7.2c0 4-3.2 7.2-7.2 7.2zM11 17h2v-6h-2v6zm0-8h2V7h-2v2z"></path>' : '<path d="M16.7 7.1l-6.3 8.5-3.3-2.5-.9 1.2 4.5 3.4L17.9 8z"></path>';

            const status = response.error_message ? 'error' : 'success';
            const notice = `<div class="woocommerce-message" role="alert" tabindex="-1">${msg}</div>`;
            wrap.prepend( `<div class="mpc-cart-messege">${notice}</div>` );
            $( 'body' ).append( `<div class="mpc-popup mpc-popify mpc-cart-messege">${notice}</div>` );
            
            setTimeout( () => $( 'body' ).find( '.mpc-popify' ).remove(), 2000 );
        }

        triggerAddToCart( e ){
            e.preventDefault();
            const wrap = $( e.currentTarget ).closest( '.mpc-container' );

            const tableId = parseInt( wrap.find( 'table.mpc-wrap' ).attr( 'data-table_id' ) );
            const data    = window.mpcTables.getTableData( tableId );
            if( $.isEmptyObject( data ) ){
                this.addNotice( `<p class="woocommerce-error">${ mpc_frontend.blank_submit }</p>`, wrap );
                return;
            }

            let cart = {};
            Object.keys( data ).forEach( i => {
                const item = data[ i ];
                let ifAdd  = true === item.checked && item.qty > 0 && -1 !== [ 'simple', 'variable' ].indexOf( item.type );
                ifAdd      = 'variable' === item.type && $.isEmptyObject( item.variation ) ? false : ifAdd;

                if( ifAdd ){
                    cart[ item.product_id ] = {
                        type: item.type,
                        qty:  item.qty,
                    };
                    if( 'variable' === item.type ){
                        cart[ item.product_id ].variation_id = item.variation.variation_id;
                        cart[ item.product_id ].attributes   = item.variation.attributes__;
                    }
                }
            });

            cart = window.mpcHooks.applyFilters( 'mpc_cart_items_data', cart, data );
            window.mpcHooks.doAction( 'mpc_add_to_cart', cart, wrap );
        }
	}
	new MPCFrontAddToCart();
} )( jQuery, window, document );
