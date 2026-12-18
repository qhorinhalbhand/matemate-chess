// Keep search-only keys consistent with PlayerSearch::fold. Never rewrite displayed names.
(() => {
    'use strict';
    const extra = {'ß':'ss', 'ø':'o', 'đ':'d', 'ł':'l', 'æ':'ae', 'œ':'oe', 'ı':'i'};
    window.MateMateFold = text => String(text ?? '').trim().toLowerCase().normalize('NFD')
        .replace(/\p{M}+/gu, '').replace(/[ßøđłæœı]/gu, c => extra[c]);
})();
