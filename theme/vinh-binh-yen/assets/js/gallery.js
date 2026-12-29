/* Bộ ảnh phòng: bấm ảnh để mở lớn, vuốt, bấm mũi tên hoặc dùng phím trái phải để xem tiếp. */
( function () {
	const box = document.querySelector( '[data-gallery]' );
	if ( ! box ) return;
	const view = box.querySelector( 'dialog' ), track = view.querySelector( '.vby-track' ), slides = [ ...track.children ],
		num = view.querySelector( '.vby-count b' ), strip = box.querySelector( '.vby-strip' ), calm = matchMedia( '(prefers-reduced-motion: reduce)' );
	let at = 0, from = null;

	const load = i => {
		const im = slides[ i ] && slides[ i ].querySelector( 'img' );
		if ( im && im.dataset.src ) { im.src = im.dataset.src; delete im.dataset.src; }
	};
	const mark = i => {
		at = i; num.textContent = i + 1;
		[ i, i + 1, i - 1 ].forEach( load );
		view.querySelector( '.vby-prev' ).disabled = i === 0;
		view.querySelector( '.vby-next' ).disabled = i === slides.length - 1;
	};
	const go = ( i, smooth ) => {
		i = Math.max( 0, Math.min( slides.length - 1, i ) );
		mark( i );
		track.scrollTo( { left: i * track.clientWidth, behavior: smooth && ! calm.matches ? 'smooth' : 'instant' } );
	};
	const open = ( i, el ) => {
		from = el;
		if ( ! view.showModal ) return;
		view.showModal();
		document.documentElement.style.overflow = 'hidden';
		go( i, false );
		track.focus( { preventScroll: true } );
	};
	view.addEventListener( 'close', () => {
		document.documentElement.style.overflow = '';
		if ( from ) from.focus( { preventScroll: true } );
	} );

	let wait;
	track.addEventListener( 'scroll', () => {
		clearTimeout( wait );
		load( Math.round( track.scrollLeft / track.clientWidth ) );
		wait = setTimeout( () => { if ( view.open ) mark( Math.round( track.scrollLeft / track.clientWidth ) ); }, 90 );
	}, { passive: true } );
	addEventListener( 'resize', () => { if ( view.open ) go( at, false ); } );

	view.addEventListener( 'keydown', e => {
		const d = { ArrowLeft: -1, ArrowRight: 1 }[ e.key ];
		if ( d ) { e.preventDefault(); go( at + d, true ); }
	} );
	view.addEventListener( 'click', e => {
		const step = e.target.closest( '[data-step]' );
		if ( step ) go( at + +step.dataset.step, true );
		else if ( e.target.closest( '.vby-x' ) || ( ! e.target.closest( 'img, figcaption, .vby-count' ) && ! dragged ) ) view.close();
	} );

	// Kéo bằng chuột trên máy tính; trên điện thoại trình duyệt tự lo phần vuốt.
	let x0 = null, dragged = false;
	track.addEventListener( 'pointerdown', e => { dragged = false; if ( e.pointerType === 'mouse' && e.button === 0 ) x0 = e.clientX; } );
	addEventListener( 'pointerup', e => {
		if ( x0 === null ) return;
		const dx = e.clientX - x0; x0 = null;
		if ( Math.abs( dx ) > 40 ) { dragged = true; go( at + ( dx < 0 ? 1 : -1 ), true ); setTimeout( () => { dragged = false; }, 0 ); }
	} );

	box.querySelectorAll( '[data-open]' ).forEach( b => b.addEventListener( 'click', () => open( +b.dataset.open, b ) ) );
	const main = document.querySelectorAll( '.gal > img' );
	main.forEach( ( im, i ) => {
		im.tabIndex = 0; im.setAttribute( 'role', 'button' ); im.classList.add( 'vby-can-open' );
		im.addEventListener( 'click', () => open( i, im ) );
		im.addEventListener( 'keydown', e => { if ( e.key === 'Enter' || e.key === ' ' ) { e.preventDefault(); open( i, im ); } } );
	} );

	const rails = box.querySelectorAll( '[data-rail]' );
	const ends = () => {
		rails[ 0 ].disabled = strip.scrollLeft < 4;
		rails[ 1 ].disabled = strip.scrollLeft > strip.scrollWidth - strip.clientWidth - 4;
	};
	rails.forEach( b => b.addEventListener( 'click', () => strip.scrollBy( { left: b.dataset.rail * strip.clientWidth * .8, behavior: calm.matches ? 'instant' : 'smooth' } ) ) );
	strip.addEventListener( 'scroll', ends, { passive: true } );
	addEventListener( 'resize', ends );
	ends();
}() );
