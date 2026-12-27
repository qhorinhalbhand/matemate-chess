(() => {
    'use strict';
    // Original MateMate piece silhouettes in a 48 × 48 view box.
    const paths = {
        K: ['M21 4H27V9H33V14H27V20C43 6 46 25 35 33V37H13V33C2 25 5 6 21 20V14H15V9H21Z',
            'M13 33Q24 29 35 33M24 22V30'],
        Q: ['M12 37L5 14L16 25L14 10L21 23L24 6L27 23L34 10L32 25L43 14L36 37Z',
            'M12 32Q24 27 36 32'],
        R: ['M12 37L15 32V20L9 16V6H15V12H21V6H27V12H33V6H39V16L33 20V32L36 37Z',
            'M15 20H33M15 32H33'],
        B: ['M12 37Q21 33 15 28Q5 21 24 6L29 11L21 22L32 14Q41 23 33 28Q27 33 36 37Z',
            'M16 28H32M17 32H31'],
        N: ['M10 37Q11 31 25 21L17 23L11 29L5 24L15 11L14 5L21 9L25 5L26 10Q41 13 37 37Z',
            'M17 16H19M10 23L11 22M26 14Q34 17 33 32'],
        P: ['M12 37Q11 32 18 28L20 21A8 8 0 1 1 28 21L30 28Q37 32 36 37Z',
            'M20 22H28'],
    };

    function piece(symbol) {
        const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        svg.setAttribute('viewBox', '0 0 48 48');
        svg.setAttribute('aria-hidden', 'true');
        const type = symbol.toUpperCase();
        const [shape, detail] = paths[type];
        const ink = '#10171f', fill = symbol === type ? '#fff' : ink;
        function line(d, colour, stroke = ink) {
            const path = document.createElementNS(svg.namespaceURI, 'path');
            path.setAttribute('d', d);
            path.setAttribute('stroke', stroke);
            path.setAttribute('fill', colour);
            path.setAttribute('stroke-width', '2');
            path.setAttribute('stroke-linejoin', 'round');
            path.setAttribute('stroke-linecap', 'round');
            svg.append(path);
        }
        line(shape + 'M12 37H36L40 42V43H8V42Z', fill);
        line(detail, 'none', symbol === type ? ink : '#dde7ef');
        const crown = type === 'Q' ? [[5,13],[14,9],[24,5],[34,9],[43,13]] : [];
        if (type === 'B') crown.push([24,6]);
        for (const [x,y] of crown) line(`M${x-2.4} ${y}a2.4 2.4 0 1 1 4.8 0a2.4 2.4 0 1 1 -4.8 0`, fill);
        return svg;
    }

    for (const cell of document.querySelectorAll('table.board td[data-print-piece]')) {
        const symbol=cell.dataset.printPiece;
        if (/^[KQRBNPkqrbnp]$/.test(symbol)) cell.replaceChildren(piece(symbol));
    }

    // Only the FEN is needed to render, independent of the source or variant.
    function draw(board, fen, flipped, labels) {
        const squares = fen.split(' ')[0].replaceAll('/', '').replace(/[1-8]/g, n => ' '.repeat(+n));
        const names = labels.pieces.split(',');
        const description = [];
        board.replaceChildren();
        const cell = (text, style) => {
            const node = document.createElement('span');
            node.textContent = text;
            node.className = style;
            board.append(node);
            return node;
        };
        const axis = Array.from({length: 8}, (_, i) => flipped ? 7-i : i);
        for (const y of axis) {
            cell(8-y, 'mm-axis');
            for (const x of axis) {
                const square = 'abcdefgh'[x] + (8-y);
                const node = cell('', (x+y)%2 ? 'mm-dark' : 'mm-light');
                node.dataset.square = square;
                const symbol = squares[8*y+x];
                if (symbol === ' ') continue;
                node.append(piece(symbol));
                node.dataset.piece = symbol;
                description.push([square, symbol === symbol.toUpperCase() ? labels.w : labels.b,
                    names['KQRBNP'.indexOf(symbol.toUpperCase())]].join(' '));
            }
        }
        cell('', 'mm-axis');
        axis.forEach(x => cell('abcdefgh'[x], 'mm-axis'));
        board.setAttribute('aria-label', description.join(', '));
    }

    const de=document.documentElement.lang.startsWith('de');
    window.mmDrawPosition=(board,fen)=>draw(board,fen,false,de?
        {pieces:'König,Dame,Turm,Läufer,Springer,Bauer',w:'Weiß',b:'Schwarz'}:
        {pieces:'king,queen,rook,bishop,knight,pawn',w:'White',b:'Black'});
    for (const board of document.querySelectorAll('[data-position][data-diagram]')) window.mmDrawPosition(board,board.dataset.position);
    for (const picker of document.querySelectorAll('[data-picker960]')) {
        const input=picker.querySelector('[name=position960]'), board=picker.querySelector('[data-diagram]');
        const update=()=>{
            picker.querySelector('[name=confirm960]').checked=false;
            board.hidden=!input.validity.valid || !Number.isInteger(input.valueAsNumber);
            if (board.hidden) {
                board.replaceChildren();
                board.removeAttribute('aria-label');
                return;
            }
            const n=input.valueAsNumber, files=Array(8).fill('');
            files[2*(n%4)+1]=files[2*(Math.floor(n/4)%4)]='B';
            files[files.flatMap((v,i)=>v?[]:[i])[Math.floor(n/16)%6]]='Q';
            const pieces='NNRKR NRNKR NRKNR NRKRN RNNKR RNKNR RNKRN RKNNR RKNRN RKRNN'.split(' ')[Math.floor(n/96)].split('');
            const rank=files.map(v=>v||pieces.shift()).join('');
            window.mmDrawPosition(board,rank.toLowerCase()+'/pppppppp/8/8/8/8/PPPPPPPP/'+rank);
        };
        input.addEventListener('input',update);
        picker.querySelectorAll('[data-step]').forEach(button=>button.onclick=()=>{
            const step=Number(button.dataset.step);
            let r;
            do { r=crypto.getRandomValues(new Uint16Array(1))[0]; } while (r>=65280);
            input.value=step?(Number(input.value)+step+960)%960:r%960;
            update();
        });
        update();
    }
    for (const box of document.querySelectorAll('[data-variant960]')) {
        const f=box.form.elements, manual=box.querySelector('fieldset');
        const sync=()=>{
            box.hidden=box.disabled=f.discipline.value!=='960';
            manual.hidden=manual.disabled=!['manual','select'].includes(f.mode960.value);
        };
        box.form.addEventListener('change',sync);
        f.discipline.addEventListener('change',sync);
        sync();
    }
    document.querySelectorAll('[data-opening-editor]').forEach(form => {
        const labels = form.dataset;
        const moves = form.elements.opening_moves;
        const original = moves.value;
        const status = form.querySelector('[role=status]');
        const board = form.querySelector('[data-diagram]');
        const fen = form.querySelector('[data-fen]');
        const save = form.querySelector('[data-book-save]');
        let flipped = false, timer, request = 0;
        form.querySelector('[data-flip]').addEventListener('click', () => {
            flipped = !flipped;
            if (fen.textContent) draw(board, fen.textContent, flipped, labels);
        });
        function schedule() {
            const current = ++request;
            clearTimeout(timer);
            if (save) save.disabled = true;
            status.textContent = labels.checking;
            board.hidden = true;
            fen.textContent = '';
            timer = setTimeout(async () => {
                const body = new FormData(form);
                body.set('matemate_task', 'opening_preview');
                body.set('moves', moves.value);
                body.delete('opening_moves');
                body.delete('opening_name');
                try {
                    const response = await fetch('index.php?option=com_matemate&view=openings', {method: 'POST', body});
                    const result = await response.json();
                    if (current !== request) return;
                    if (!response.ok || !result.fen) throw new Error();
                    draw(board, result.fen, flipped, labels);
                    board.hidden = false;
                    fen.textContent = result.fen;
                    const turn = result.fen.split(' ')[1] === 'w' ? labels.white : labels.black;
                    const message = result.error ? labels.ply+' '+result.ply+' ('+result.error+'). '+labels.last+' · ' : '';
                    status.textContent = message + turn + ' · ' + result.notation.toUpperCase();
                    status.classList.toggle('fw-bold', Boolean(result.error));
                    if (save) save.disabled = Boolean(result.error) && !(labels.legacy && moves.value === original);
                } catch {
                    if (request === current) status.textContent = labels.failed;
                }
            }, 220);
        }
        moves.addEventListener('input', schedule);
        form.elements.notation.addEventListener('change', schedule);
        schedule();
    });
})();
