/*!
 * Woo Catégorie Plus — frontend
 * JavaScript natif, sans dépendance (pas de jQuery requis).
 * Carrousels, pagination des catégories, comptes à rebours (un seul minuteur partagé),
 * onglets et défilement infini (IntersectionObserver + endpoint wc-ajax).
 */
(function () {
	'use strict';

	var DATA = window.wcpData || {};
	var I18N = DATA.i18n || {};
	var WIDGETS = [ 'wcp-category-grid', 'wcp-category-bar', 'wcp-category-columns', 'wcp-product-box', 'wcp-flash-sale', 'wcp-category-tabs', 'wcp-product-feed' ];

	function $all( root, sel ) {
		return Array.prototype.slice.call( root.querySelectorAll( sel ) );
	}
	function isEditor() {
		return document.body && document.body.classList.contains( 'elementor-editor-active' );
	}
	function isVisible( el ) {
		return !! ( el.offsetWidth || el.offsetHeight || el.getClientRects().length );
	}
	// Limite un gestionnaire (scroll/resize) à ~15 appels par seconde, avec appel final garanti.
	function rafThrottle( fn ) {
		var timer = null;
		var last = 0;
		return function () {
			var wait = 66 - ( Date.now() - last );
			if ( timer ) {
				return;
			}
			timer = setTimeout( function () {
				timer = null;
				last = Date.now();
				fn();
			}, Math.max( 0, wait ) );
		};
	}
	function onResize( el, fn ) {
		if ( 'ResizeObserver' in window ) {
			new ResizeObserver( rafThrottle( fn ) ).observe( el );
		} else {
			window.addEventListener( 'resize', rafThrottle( fn ), { passive: true } );
		}
	}
	function dirFactor( el ) {
		return getComputedStyle( el ).direction === 'rtl' ? -1 : 1;
	}

	/* ------------------------------------------------------------------
	 * Comptes à rebours : un seul setInterval pour toute la page.
	 * ------------------------------------------------------------------ */
	var timers = [];
	var tickHandle = null;

	function pad( n ) {
		return n < 10 ? '0' + n : String( n );
	}
	function setUnit( u, v ) {
		if ( ! u ) {
			return;
		}
		var txt = pad( v );
		var num = u.firstElementChild;
		if ( num.textContent !== txt ) {
			num.textContent = txt;
		}
	}
	function countdownEnded( el ) {
		if ( isEditor() ) {
			return;
		}
		var action = el.getAttribute( 'data-on-end' );
		var target = el.getAttribute( 'data-end' );
		switch ( action ) {
			case 'reload':
				// Garde-fou : une seule tentative par échéance (évite toute boucle si l'horloge du visiteur est décalée).
				try {
					var key = 'wcp-reload-' + target;
					if ( sessionStorage.getItem( key ) ) {
						return;
					}
					sessionStorage.setItem( key, '1' );
				} catch ( e ) {}
				setTimeout( function () {
					window.location.reload();
				}, 1200 );
				break;
			case 'hide-widget':
				var w = el.closest( '.elementor-widget' ) || el.closest( '[data-wcp-period]' );
				if ( w ) {
					w.style.display = 'none';
				}
				break;
			case 'hide-parent':
				if ( el.parentElement ) {
					el.parentElement.hidden = true;
				}
				break;
			default:
				var p = el.closest( '.wcp-period' );
				( p || el ).hidden = true;
		}
	}
	function tick() {
		var now = Date.now();
		timers = timers.filter( function ( t ) {
			if ( ! t.el.isConnected ) {
				return false;
			}
			var diff = Math.max( 0, t.end - now );
			var s = Math.floor( diff / 1000 );
			var d = Math.floor( s / 86400 );
			setUnit( t.u.d, d );
			setUnit( t.u.h, t.u.d ? Math.floor( ( s % 86400 ) / 3600 ) : Math.floor( s / 3600 ) );
			setUnit( t.u.m, Math.floor( ( s % 3600 ) / 60 ) );
			setUnit( t.u.s, s % 60 );
			if ( t.u.d ) {
				t.u.d.classList.toggle( 'is-hidden', d === 0 );
			}
			if ( diff <= 0 ) {
				countdownEnded( t.el );
				return false;
			}
			return true;
		} );
		if ( ! timers.length && tickHandle ) {
			clearInterval( tickHandle );
			tickHandle = null;
		}
	}
	function initCountdowns( root ) {
		$all( root, '.wcp-countdown[data-end]' ).forEach( function ( el ) {
			if ( el._wcp ) {
				return;
			}
			el._wcp = 1;
			var u = {};
			$all( el, '[data-u]' ).forEach( function ( unit ) {
				u[ unit.getAttribute( 'data-u' ) ] = unit;
			} );
			timers.push( { el: el, end: parseInt( el.getAttribute( 'data-end' ), 10 ) * 1000, u: u } );
		} );
		if ( timers.length && ! tickHandle ) {
			tick();
			tickHandle = setInterval( tick, 1000 );
		}
	}

	/* ------------------------------------------------------------------
	 * Défilement infini / « Voir plus »
	 * ------------------------------------------------------------------ */
	var io = null;
	function observer() {
		if ( io || ! ( 'IntersectionObserver' in window ) ) {
			return io;
		}
		io = new IntersectionObserver(
			function ( entries ) {
				entries.forEach( function ( entry ) {
					if ( entry.isIntersecting && entry.target._wcpFeed ) {
						entry.target._wcpFeed.load();
					}
				} );
			},
			{ rootMargin: '0px 0px 900px 0px' }
		);
		return io;
	}

	function Feed( el ) {
		this.el = el;
		this.q = el.getAttribute( 'data-wcp-feed' );
		this.sig = el.getAttribute( 'data-sig' );
		this.page = parseInt( el.getAttribute( 'data-page' ), 10 ) || 0;
		this.more = el.getAttribute( 'data-more' ) === '1';
		this.mode = el.getAttribute( 'data-mode' );
		this.carousel = el.getAttribute( 'data-layout' ) === 'carousel';
		this.list = el.querySelector( '.wcp-products' );
		this.btn = el.querySelector( '.wcp-more' );
		this.status = el.querySelector( '.wcp-feed__status' );
		this.sentinel = el.querySelector( '.wcp-feed__sentinel' );
		var tpl = el.querySelector( '.wcp-skeleton-tpl' );
		this.skeleton = tpl ? tpl.innerHTML : '';
		this.cat = 0;
		this.busy = false;
		this.ctrl = null;

		var self = this;
		if ( this.btn ) {
			this.btn.addEventListener( 'click', function () {
				self.load();
			} );
		}
		if ( this.sentinel && this.mode === 'infinite' ) {
			this.sentinel._wcpFeed = this;
			if ( observer() ) {
				io.observe( this.sentinel );
			} else if ( this.btn ) {
				this.btn.hidden = false; // Navigateur ancien : repli sur le bouton.
			}
		}
		this.ui();
	}

	Feed.prototype.columns = function () {
		var c = parseFloat( getComputedStyle( this.list ).getPropertyValue( '--wcp-cols' ) ) || 4;
		return Math.min( 6, Math.max( 2, Math.ceil( c ) ) );
	};

	Feed.prototype.url = function () {
		var base = DATA.ajaxUrl || '/?wc-ajax=wcp_products';
		return base + ( base.indexOf( '?' ) > -1 ? '&' : '?' ) +
			'q=' + encodeURIComponent( this.q ) +
			'&sig=' + encodeURIComponent( this.sig ) +
			'&page=' + ( this.page + 1 ) +
			( this.cat ? '&cat=' + this.cat : '' );
	};

	Feed.prototype.load = function () {
		if ( this.busy || ! this.more || ! this.q ) {
			return;
		}
		if ( ! isVisible( this.el ) ) {
			return; // Onglet caché : chargé à l'activation.
		}
		var self = this;
		this.busy = true;
		this.el.classList.add( 'is-loading' );
		if ( this.btn ) {
			this.btn.disabled = true;
		}
		if ( this.status ) {
			this.status.textContent = '';
		}

		var skels = [];
		if ( this.skeleton ) {
			var n = this.columns() * ( this.carousel ? 1 : 2 );
			for ( var i = 0; i < n; i++ ) {
				var t = document.createElement( 'template' );
				t.innerHTML = this.skeleton;
				var node = t.content.firstElementChild;
				skels.push( node );
				this.list.appendChild( node );
			}
		}
		function clearSkels() {
			skels.forEach( function ( s ) {
				if ( s.parentNode ) {
					s.parentNode.removeChild( s );
				}
			} );
		}

		this.ctrl = 'AbortController' in window ? new AbortController() : null;
		var token = this.token = ( this.token || 0 ) + 1;

		fetch( this.url(), { credentials: 'same-origin', signal: this.ctrl ? this.ctrl.signal : undefined } )
			.then( function ( r ) {
				return r.ok ? r.json() : Promise.reject( new Error( r.status ) );
			} )
			.then( function ( res ) {
				if ( token !== self.token ) {
					return; // Requête remplacée (filtre changé entre-temps).
				}
				clearSkels();
				if ( ! res || ! res.success ) {
					throw new Error( 'bad response' );
				}
				var tpl = document.createElement( 'template' );
				tpl.innerHTML = res.data.html;
				$all( tpl.content, '.wcp-card' ).forEach( function ( c ) {
					c.classList.add( 'wcp-card--in' );
				} );
				self.list.appendChild( tpl.content );
				self.page = res.data.page;
				self.more = !! res.data.has_more;
				initCountdowns( self.list );
				if ( window.jQuery ) {
					window.jQuery( document.body ).trigger( 'wcp:products-loaded', [ self.el ] );
				}
			} )
			[ 'catch' ]( function ( err ) {
				clearSkels();
				if ( token !== self.token || ( err && err.name === 'AbortError' ) ) {
					return;
				}
				self.error();
			} )
			.then( function () {
				if ( token !== self.token ) {
					return;
				}
				self.busy = false;
				self.el.classList.remove( 'is-loading' );
				self.ui();
				// Si la sentinelle est toujours visible (grand écran), on relance l'observation.
				if ( self.more && self.sentinel && io && self.mode === 'infinite' ) {
					io.unobserve( self.sentinel );
					io.observe( self.sentinel );
				}
				if ( self.carousel ) {
					var sc = self.el.querySelector( '.wcp-scroller' );
					if ( sc && sc._wcpUpdate ) {
						sc._wcpUpdate();
					}
				}
			} );
	};

	Feed.prototype.error = function () {
		var self = this;
		if ( ! this.status ) {
			return;
		}
		this.status.innerHTML = '';
		var msg = document.createElement( 'span' );
		msg.textContent = ( I18N.error || 'Erreur' ) + ' ';
		var retry = document.createElement( 'button' );
		retry.type = 'button';
		retry.className = 'wcp-retry';
		retry.textContent = I18N.retry || 'Réessayer';
		retry.addEventListener( 'click', function () {
			self.status.textContent = '';
			self.load();
		} );
		this.status.appendChild( msg );
		this.status.appendChild( retry );
		this.more = true;
	};

	Feed.prototype.ui = function () {
		if ( this.btn ) {
			this.btn.disabled = false;
			this.btn.hidden = ! this.more || ( this.mode === 'infinite' && !! io );
		}
		if ( this.sentinel ) {
			this.sentinel.hidden = ! this.more;
		}
		if ( ! this.more && this.page > 1 && this.status && ! this.status.firstChild ) {
			this.status.textContent = this.status.getAttribute( 'data-end-text' ) || '';
		}
	};

	Feed.prototype.activate = function () {
		if ( this.page === 0 ) {
			this.load();
		} else if ( this.sentinel && io && this.more ) {
			io.unobserve( this.sentinel );
			io.observe( this.sentinel );
		}
	};

	Feed.prototype.reset = function ( cat ) {
		if ( this.ctrl ) {
			this.ctrl.abort();
		}
		this.token = ( this.token || 0 ) + 1;
		this.cat = cat || 0;
		this.page = 0;
		this.more = true;
		this.busy = false;
		this.list.innerHTML = '';
		if ( this.status ) {
			this.status.textContent = '';
		}
		if ( this.carousel ) {
			this.list.scrollLeft = 0;
		}
		this.load();
	};

	function initFeeds( root ) {
		$all( root, '.wcp-feed[data-wcp-feed]' ).forEach( function ( el ) {
			if ( el._wcpFeed ) {
				return;
			}
			el._wcpFeed = new Feed( el );
			if ( el._wcpFeed.page === 0 && isVisible( el ) ) {
				el._wcpFeed.load();
			}
		} );
	}

	/* ------------------------------------------------------------------
	 * Carrousels produits (défilement natif + scroll-snap)
	 * ------------------------------------------------------------------ */
	function initScrollers( root ) {
		$all( root, '.wcp-scroller' ).forEach( function ( sc ) {
			if ( sc._wcp ) {
				return;
			}
			sc._wcp = 1;
			var vp = sc.querySelector( '.wcp-scroller__viewport' );
			var prev = sc.querySelector( '.wcp-arrow--prev' );
			var next = sc.querySelector( '.wcp-arrow--next' );
			var feedEl = sc.closest( '.wcp-feed' );

			function feed() {
				return feedEl && feedEl._wcpFeed;
			}
			function update() {
				var max = vp.scrollWidth - vp.clientWidth;
				var x = Math.abs( vp.scrollLeft );
				var f = feed();
				if ( prev ) {
					prev.disabled = x <= 2;
				}
				if ( next ) {
					next.disabled = x >= max - 2 && ! ( f && f.more );
				}
				sc.classList.toggle( 'is-static', max <= 2 && ! ( f && f.more ) );
				// Arrivé près de la fin : on charge la suite (défilement infini horizontal).
				if ( f && f.more && f.mode !== 'none' && x >= max - vp.clientWidth * 0.6 ) {
					f.load();
				}
			}
			function go( dir ) {
				vp.scrollBy( { left: dir * vp.clientWidth * 0.9 * dirFactor( vp ), behavior: 'smooth' } );
			}
			if ( prev ) {
				prev.addEventListener( 'click', function () {
					go( -1 );
				} );
			}
			if ( next ) {
				next.addEventListener( 'click', function () {
					go( 1 );
				} );
			}
			vp.addEventListener( 'scroll', rafThrottle( update ), { passive: true } );
			onResize( vp, update );
			sc._wcpUpdate = update;
			update();
		} );
	}

	/* ------------------------------------------------------------------
	 * Grille de catégories : pagination par pages (lignes × colonnes)
	 * ------------------------------------------------------------------ */
	function initCatGrids( root ) {
		$all( root, '.wcp-catgrid--carousel' ).forEach( function ( g ) {
			if ( g._wcp ) {
				return;
			}
			g._wcp = 1;
			var vp = g.querySelector( '.wcp-catgrid__viewport' );
			var track = g.querySelector( '.wcp-catgrid__track' );
			var items = $all( track, '.wcp-cat' );
			var rows = Math.max( 1, parseInt( g.getAttribute( 'data-rows' ), 10 ) || 1 );
			var prev = g.querySelector( '.wcp-arrow--prev' );
			var next = g.querySelector( '.wcp-arrow--next' );
			var dots = g.querySelector( '.wcp-dots' );
			var pages = 0;
			var lastCols = 0;

			function index() {
				return vp.clientWidth ? Math.round( Math.abs( vp.scrollLeft ) / vp.clientWidth ) : 0;
			}
			function goTo( i ) {
				i = Math.max( 0, Math.min( pages - 1, i ) );
				vp.scrollTo( { left: i * vp.clientWidth * dirFactor( vp ), behavior: 'smooth' } );
			}
			function update() {
				var i = index();
				if ( prev ) {
					prev.disabled = i <= 0;
				}
				if ( next ) {
					next.disabled = i >= pages - 1;
				}
				if ( dots ) {
					$all( dots, 'button' ).forEach( function ( b, j ) {
						b.classList.toggle( 'is-active', j === i );
						b.setAttribute( 'aria-selected', j === i ? 'true' : 'false' );
					} );
				}
			}
			function layout() {
				var cols = Math.max( 1, Math.round( parseFloat( getComputedStyle( g ).getPropertyValue( '--wcp-cols' ) ) || 8 ) );
				if ( cols === lastCols ) {
					update();
					return;
				}
				lastCols = cols;
				var per = cols * rows;
				var frag = document.createDocumentFragment();
				pages = 0;
				for ( var i = 0; i < items.length; i += per ) {
					var page = document.createElement( 'div' );
					page.className = 'wcp-catgrid__page';
					items.slice( i, i + per ).forEach( function ( it ) {
						page.appendChild( it );
					} );
					frag.appendChild( page );
					pages++;
				}
				track.innerHTML = '';
				track.appendChild( frag );
				g.classList.add( 'is-paged' );
				g.classList.toggle( 'is-single', pages <= 1 );
				if ( dots ) {
					dots.innerHTML = '';
					for ( var d = 0; d < pages; d++ ) {
						var b = document.createElement( 'button' );
						b.type = 'button';
						b.setAttribute( 'role', 'tab' );
						b.setAttribute( 'aria-label', String( d + 1 ) );
						b.addEventListener( 'click', goTo.bind( null, d ) );
						dots.appendChild( b );
					}
				}
				vp.scrollLeft = 0;
				update();
			}

			if ( prev ) {
				prev.addEventListener( 'click', function () {
					goTo( index() - 1 );
				} );
			}
			if ( next ) {
				next.addEventListener( 'click', function () {
					goTo( index() + 1 );
				} );
			}
			vp.addEventListener( 'scroll', rafThrottle( update ), { passive: true } );
			onResize( g, layout );
			layout();
		} );
	}

	/* ------------------------------------------------------------------
	 * Onglets (accessibles au clavier) + chargement à la demande
	 * ------------------------------------------------------------------ */
	function refreshPanel( panel ) {
		var f = panel.querySelector( '.wcp-feed' );
		if ( f && f._wcpFeed ) {
			f._wcpFeed.activate();
		}
		$all( panel, '.wcp-scroller' ).forEach( function ( sc ) {
			if ( sc._wcpUpdate ) {
				sc._wcpUpdate();
			}
		} );
	}

	function initTabs( root ) {
		$all( root, '.wcp-tabs' ).forEach( function ( w ) {
			if ( w._wcp ) {
				return;
			}
			w._wcp = 1;
			var tabs = $all( w, '.wcp-tab' );
			var nav = w.querySelector( '.wcp-tabs__nav' );
			var ink = w.querySelector( '.wcp-tabs__ink' );
			// Indicateur glissant sous l'onglet actif.
			function moveInk() {
				var active = nav && nav.querySelector( '.wcp-tab.is-active' );
				if ( ! ink || ! active ) {
					return;
				}
				ink.style.width = active.offsetWidth + 'px';
				ink.style.transform = 'translateX(' + active.offsetLeft + 'px)';
			}
			if ( ink && nav ) {
				nav.classList.add( 'has-ink' );
				ink.style.transition = 'none';
				moveInk();
				setTimeout( function () {
					ink.style.transition = '';
				}, 50 );
				onResize( nav, moveInk );
				if ( document.fonts && document.fonts.ready ) {
					document.fonts.ready.then( moveInk );
				}
			}
			function activate( i, focus ) {
				tabs.forEach( function ( t, j ) {
					var on = i === j;
					t.classList.toggle( 'is-active', on );
					t.setAttribute( 'aria-selected', on ? 'true' : 'false' );
					t.tabIndex = on ? 0 : -1;
					var panel = document.getElementById( t.getAttribute( 'aria-controls' ) );
					if ( panel ) {
						panel.hidden = ! on;
						panel.classList.toggle( 'is-active', on );
						if ( on ) {
							refreshPanel( panel );
						}
					}
				} );
				moveInk();
				if ( focus ) {
					tabs[ i ].focus();
				}
				tabs[ i ].scrollIntoView( { block: 'nearest', inline: 'nearest' } );
			}
			tabs.forEach( function ( t, i ) {
				t.addEventListener( 'click', function () {
					activate( i );
				} );
				t.addEventListener( 'keydown', function ( e ) {
					var k = e.key;
					var n = null;
					if ( k === 'ArrowRight' ) {
						n = ( i + 1 ) % tabs.length;
					} else if ( k === 'ArrowLeft' ) {
						n = ( i - 1 + tabs.length ) % tabs.length;
					} else if ( k === 'Home' ) {
						n = 0;
					} else if ( k === 'End' ) {
						n = tabs.length - 1;
					}
					if ( n !== null ) {
						e.preventDefault();
						activate( n, true );
					}
				} );
			} );
		} );
	}

	/* ------------------------------------------------------------------
	 * Filtres du flux produits (noms de catégories)
	 * ------------------------------------------------------------------ */
	function initFilters( root ) {
		$all( root, '.wcp-feedw' ).forEach( function ( w ) {
			if ( w._wcp ) {
				return;
			}
			w._wcp = 1;
			var chips = $all( w, '.wcp-feedw__filters [data-cat]' );
			var feedEl = w.querySelector( '.wcp-feed' );
			chips.forEach( function ( chip ) {
				chip.addEventListener( 'click', function () {
					if ( ! feedEl || ! feedEl._wcpFeed || chip.classList.contains( 'is-active' ) ) {
						return;
					}
					chips.forEach( function ( c ) {
						var on = c === chip;
						c.classList.toggle( 'is-active', on );
						c.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
					} );
					var top = w.getBoundingClientRect().top;
					if ( top < 0 ) {
						window.scrollBy( { top: top - 20, behavior: 'smooth' } );
					}
					feedEl._wcpFeed.reset( parseInt( chip.getAttribute( 'data-cat' ), 10 ) || 0 );
				} );
			} );
		} );
	}

	/* ------------------------------------------------------------------
	 * Initialisation (page + éditeur Elementor)
	 * ------------------------------------------------------------------ */
	function init( root ) {
		root = root || document;
		initCountdowns( root );
		initFeeds( root );
		initScrollers( root );
		initCatGrids( root );
		initTabs( root );
		initFilters( root );
	}
	window.wcpInit = init;

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			init( document );
		} );
	} else {
		init( document );
	}

	var hooked = false;
	function hookElementor() {
		if ( hooked || ! window.elementorFrontend || ! window.elementorFrontend.hooks ) {
			return;
		}
		hooked = true;
		WIDGETS.forEach( function ( name ) {
			window.elementorFrontend.hooks.addAction( 'frontend/element_ready/' + name + '.default', function ( $scope ) {
				init( $scope[ 0 ] || $scope );
			} );
		} );
	}
	hookElementor();
	if ( window.jQuery ) {
		window.jQuery( window ).on( 'elementor/frontend/init', hookElementor );
	}
	window.addEventListener( 'elementor/frontend/init', hookElementor );
})();
