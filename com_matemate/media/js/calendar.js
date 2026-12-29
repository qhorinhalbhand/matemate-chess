(() => {
    'use strict';
    document.querySelectorAll('.mm-cc').forEach(root => {
        let index = 10000;
        const search = root.querySelector('[data-cc-search]');
        const feed = root.querySelector('[data-cc-feed]');
        const toolbar = root.querySelector('[data-cc-active]');
        const filters = root.querySelector('[data-cc-filters]');
        const toggle = root.querySelector('[data-cc-toggle]');
        if (toggle) toggle.hidden = false;
        root.classList.add('mm-cc-ready');
        function chip(input, label) {
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = label + ' ×';
            button.addEventListener('click', () => {
                if (input === search) input.value = '';
                else input.checked = false;
                updateList();
                search.focus();
            });
            toolbar.append(button);
        }
        function filter() {
            toolbar?.replaceChildren();
            const url = feed && new URL(feed.defaultValue);
            if (url) {
                for (const key of [...url.searchParams.keys()]) {
                    if (/^category(?:\[\d*\])?$/.test(key) || key === 'q') url.searchParams.delete(key);
                }
            }
            const groups = new Map();
            for (const box of root.querySelectorAll('[data-cc-group]:checked')) {
                chip(box, box.parentElement.textContent.trim());
                const group = box.dataset.ccGroup;
                if (!groups.has(group)) groups.set(group, []);
                groups.get(group).push(box.value);
                if (url) url.searchParams.append('category[]', box.value);
            }
            const query = search?.value.trim().toLocaleLowerCase() || '';
            if (query && toolbar) chip(search, search.value);
            let visible = 0;
            for (const item of root.querySelectorAll('[data-cc-item]')) {
                const ids = (item.dataset.ccIds || '').split(',');
                item.hidden = !(item.dataset.ccText || item.textContent).toLocaleLowerCase().includes(query)
                    || [...groups.values()].some(set => !set.some(id => ids.includes(id)));
                if (!item.hidden) visible++;
            }
            for (const period of root.querySelectorAll('[data-cc-period]')) period.hidden = !period.querySelector('article:not([hidden])');
            for (const cell of root.querySelectorAll('[data-cc-day]')) {
                const items = cell.querySelectorAll('article:not([hidden])');
                items.forEach((item, index) => item.hidden = index >= 3);
                const more = cell.querySelector('[data-cc-more]');
                more.hidden = items.length <= 3;
                more.textContent = '+ ' + (items.length - 3) + ' ' + more.dataset.ccMore;
                cell.querySelector('[data-cc-select]').setAttribute('aria-description', String(items.length));
            }
            for (const day of root.querySelectorAll('[data-cc-date]')) day.querySelector('[data-cc-day-empty]').hidden = !!day.querySelector('article:not([hidden])');
            const empty = root.querySelector('[data-cc-empty]');
            if (empty) empty.hidden = visible > 0;
            if (url) {
                if (query) url.searchParams.set('q', query);
                feed.value = url.href;
                root.querySelector('[data-cc-download]').href = url.href;
            }
        }
        let request, debounce;
        function filteredUrl(href) {
            const url = new URL(href, location.href);
            for (const key of [...url.searchParams.keys()]) {
                if (/^category(?:\[\d*\])?$/.test(key) || key === 'ccpage' || key === 'q') url.searchParams.delete(key);
            }
            if (search?.value.trim()) url.searchParams.set('q', search.value.trim());
            for (const box of root.querySelectorAll('[data-cc-group]:checked')) url.searchParams.append('category[]', box.value);
            return url;
        }
        // The server chooses between linked and automatic dates after applying filters.
        function updateList() {
            filter();
            clearTimeout(debounce);
            request?.abort();
            if (root.querySelector('[data-cc-month-view]')) {
                debounce = setTimeout(() => navigate(location.href, false, true), 160);
                return;
            }
            const results = root.querySelector('[data-cc-results]');
            if (!results) return;
            request = new AbortController();
            const url = filteredUrl(location.href);
            const desc = root.querySelector('[data-cc-sort]').getAttribute('aria-pressed') === 'true';
            url.searchParams.set('ccsort', desc ? 'desc' : 'asc');
            results.setAttribute('aria-busy', 'true');
            results.querySelector('[data-cc-pages]')?.setAttribute('hidden', '');
            const signal = request.signal;
            debounce = setTimeout(async () => {
                try {
                    const response = await fetch(url, {signal});
                    const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
                    const next = doc.querySelector('[data-cc-public] [data-cc-results]');
                    if (signal.aborted) return;
                    if (!response.ok || !next) throw Error();
                    const focused = results.querySelector('[data-cc-sort]:focus');
                    results.replaceWith(next);
                    history.replaceState(history.state, '', url);
                    if (focused) next.querySelector('[data-cc-sort]').focus({preventScroll: true});
                } catch (error) {
                    if (!signal.aborted) location.assign(url);
                }
            }, 160);
        }
        async function navigate(href, push, refresh = false) {
            clearTimeout(debounce);
            request?.abort();
            request = new AbortController();
            const {signal} = request;
            const url = filteredUrl(href);
            try {
                const response = await fetch(url, {signal});
                const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
                const view = doc.querySelector('[data-cc-public] [data-cc-month-view]');
                if (signal.aborted) return;
                if (!response.ok || !view) throw Error();
                const selected = root.querySelector('[data-cc-day].is-selected')?.dataset.ccDay;
                root.querySelector('[data-cc-month-view]').replaceWith(view);
                if (push) history.pushState(null, '', url);
                else history.replaceState(history.state, '', url);
                filter();
                if (refresh) {
                    if (selected) {
                        view.querySelector(`[data-cc-day="${selected}"]`)?.classList.add('is-selected');
                        const day = view.querySelector(`[data-cc-date="${selected}"]`);
                        if (day) day.hidden = false;
                    }
                    return;
                }
                view.querySelector('h3').setAttribute('tabindex', '-1');
                view.querySelector('h3').focus({preventScroll: true});
            } catch (error) {
                if (!signal.aborted) location.assign(url);
            }
        }
        if (root.querySelector('[data-cc-month-view]')) window.addEventListener('popstate', () => navigate(location.href, false));
        root.addEventListener('click', event => {
            if (event.ctrlKey || event.shiftKey || event.altKey || event.metaKey) return;
            const target = event.target;
            if (target.closest('[data-cc-toggle]')) toggle.setAttribute('aria-expanded', String(filters.classList.toggle('is-open')));
            if (target.closest('[data-cc-reset]')) {
                root.querySelectorAll('[data-cc-group]').forEach(box => box.checked = false);
                search.value = '';
                updateList();
            }
            const sort = target.closest('[data-cc-sort]');
            if (sort) {
                sort.setAttribute('aria-pressed', String(sort.getAttribute('aria-pressed') !== 'true'));
                updateList();
            }
            const nav = target.closest('.mm-cc-nav a');
            if (nav) {
                event.preventDefault();
                navigate(nav.href, true);
            }
            if (target.closest('[data-cc-jump]')) {
                const year = root.querySelector('[data-cc-year]');
                if (!year.reportValidity()) return;
                const url = new URL(target.dataset.ccJump, location.href);
                url.searchParams.set('month', year.value + '-' + root.querySelector('[data-cc-month]').value);
                navigate(url, true);
            }
            const cell = target.closest('[data-cc-day]');
            if (!cell) return;
            event.preventDefault();
            root.querySelectorAll('[data-cc-day]').forEach(el => el.classList.toggle('is-selected', el === cell));
            const index = [...cell.querySelectorAll('article:not([hidden])')].indexOf(target.closest('article'));
            for (const day of root.querySelectorAll('[data-cc-date]')) {
                day.hidden = day.dataset.ccDate !== cell.dataset.ccDay;
                if (day.hidden) continue;
                const details = day.querySelectorAll('article:not([hidden]) details')[index];
                if (details) details.open = true;
                const focus = details?.querySelector('summary') || day.querySelector('h3');
                focus.focus({preventScroll:true});
                focus.scrollIntoView({block:'nearest'});
            }
        });
        function compact(day) {
            const [year, month, date] = day.split('-');
            return [date, month, root.dataset.ccFormat.endsWith('Y') ? year : year.slice(-2)].join(root.dataset.ccFormat[1]);
        }
        const form = root.querySelector('[data-cc-editor]');
        function preview(output, first, rule, interval, count, through) {
            output.textContent = '';
            if (!first || !rule) return;
            const start = new Date(first + 'T00:00:00Z');
            const dates = [];
            if (Number.isInteger(interval) && interval >= 1 && interval <= 52 && count >= 1 && count <= 367) {
                for (let step = 0; dates.length < count; step += interval) {
                    const d = new Date(start);
                    if (rule === 'monthly' || rule === 'ordinal') {
                        d.setUTCMonth(start.getUTCMonth() + step, 1);
                        const month = d.getUTCMonth();
                        const offset = (start.getUTCDay() - d.getUTCDay() + 7) % 7;
                        d.setUTCDate(rule === 'monthly' ? start.getUTCDate() : 1 + offset + 7 * Math.floor((start.getUTCDate() - 1) / 7));
                        if (d.getUTCMonth() !== month) continue;
                    } else if (rule === 'annual') {
                        d.setUTCFullYear(start.getUTCFullYear() + step);
                        if (d.getUTCMonth() !== start.getUTCMonth()) continue;
                    } else {
                        d.setUTCDate(start.getUTCDate() + step * (rule === 'weekly' ? 7 : 14));
                    }
                    if (d.getUTCFullYear() > 9999) break;
                    const day = d.toISOString().slice(0, 10);
                    if (through && day > through) break;
                    dates.push(compact(day));
                }
            }
            output.textContent = dates.length && dates.length <= 366 ? dates.join(' · ') : output.dataset.ccPreview;
        }
        const zone = root.dataset.ccZone;
        const wallClock = form && new Intl.DateTimeFormat('sv-SE', {timeZone: zone, dateStyle:'short', timeStyle:'medium', hourCycle:'h23'});
        function localInstant(date, time) {
            const wall = Date.parse(date + 'T' + time + ':00Z');
            let instant = wall;
            for (let i=0; i<3; i++) {
                const local = Date.parse(wallClock.format(instant).replace(' ', 'T') + 'Z');
                if (local === wall) return instant;
                instant += wall - local;
            }
            return NaN;
        }
        function timing(part, start, event) {
            const get = key => part.querySelector('[name$="['+key+']"]');
            const end = get('end');
            const from = get('time').value;
            const until = get('until').value;
            const all = get('all_day').checked;
            if (event?.target === end) end.dataset.manual = '1';
            if (!end.dataset.manual && get('auto_end').dataset.ccAuto === '1') {
                get('auto_end').value = '1';
                const date = new Date(start.value + 'T00:00:00Z');
                if (start.value && !all && from && until && until < from) date.setUTCDate(date.getUTCDate() + 1);
                end.value = start.value ? date.toISOString().slice(0,10) : '';
            } else get('auto_end').value = '0';
            part.querySelector('[data-cc-times]').hidden = all;
            const out = part.querySelector('[data-cc-duration]');
            out.textContent = '';
            const confirm = get('confirm_long');
            const long = part.querySelector('[data-cc-long]');
            long.hidden = true;
            confirm.required = false;
            if (event && part.contains(event.target) && event.target !== confirm) confirm.checked = false;
            if (!all && start.value && end.value && from && until) {
                const finish = localInstant(end.value, until);
                const minutes = (finish - localInstant(start.value, from)) / 60000;
                if (minutes > 0) {
                    const label = new Intl.DateTimeFormat(document.documentElement.lang || 'de', {timeZone:zone, dateStyle:'full', timeStyle:'short'}).format(finish);
                    out.textContent = root.dataset.ccEndLabel + ' ' + label + ' · ' + Math.floor(minutes/60) + ' h ' + (minutes%60 ? minutes%60 + ' min' : '');
                    const changed = ['start','end','time','until'].some(key => get(key).value !== get(key).defaultValue);
                    if (changed && minutes > 960 && get('auto_end').value === '1') {
                        long.hidden = false;
                        confirm.required = true;
                        out.textContent += ' · ' + root.dataset.ccLongLabel;
                    }
                } else out.textContent = root.dataset.ccDateLabel;
            }
            const scope = get('scope');
            if (scope) {
                const apply = part.querySelector('[data-cc-apply]');
                apply.hidden = !scope.value;
                const check = get('confirm_scope');
                check.required = !!scope.value;
                check.setCustomValidity('');
                if (event && event.target !== check) check.checked = false;
                if (scope.value) {
                    const offset = field => Date.parse(field('end').defaultValue) - Date.parse(field('start').defaultValue);
                    const candidate = field => field('start').value + ' ' + (all ? '00:00' : from || '00:00');
                    const valid = start.value === start.defaultValue && candidate(get) > root.dataset.ccNow;
                    const dates = [...form.querySelectorAll('[name$="[scope]"]')].filter(s => {
                        const parent = s.closest('fieldset');
                        const field = key => parent.querySelector('[name$="['+key+']"]');
                        if (parent === part) return true;
                        return candidate(field) > root.dataset.ccNow
                            && (scope.value === 'all' || field('start').value >= start.defaultValue)
                            && field('color').value===field('color').defaultValue
                            && ['time','until'].every(key => field(key).value === get(key).defaultValue)
                            && ['time','until','start','end'].every(key => field(key).value === field(key).defaultValue)
                            && offset(field) === offset(get)
                            && field('all_day').checked === field('all_day').defaultChecked
                            && !['place','note','label'].some(key => field(key).value || field(key).defaultValue)
                            && ['status','venue'].every(key => field(key).selectedOptions[0].defaultSelected)
                            && !field('status').value && field('venue').value === '0';
                    }).map(s => compact(s.closest('fieldset').querySelector('[name$="[start]"]').value));
                    apply.querySelector('span').textContent = valid ? root.dataset.ccBatchLabel + ' ' + dates.join(' · ') : root.dataset.ccDateLabel;
                    check.setCustomValidity(valid ? '' : root.dataset.ccDateLabel);
                }
            }
        }
        // Keep large series below PHP's form variable limit, leaving CSRF and revision fields intact.
        if (form) form.addEventListener('formdata', event => {
            if (form.querySelectorAll('[name$="[start]"]').length <= 40) return;
            const parts = {};
            const data = event.formData;
            for (const [key,value] of [...data]) {
                const match = key.match(/^cc\[parts\]\[(\d+)\]\[(\w+)\]$/);
                if (!match) continue;
                (parts[match[1]] ??= {})[match[2]] = value;
                data.delete(key);
            }
            data.set('cc[parts_json]', JSON.stringify(Object.values(parts)));
        });
        let lastSource, previewRequest;
        async function previewSource(field) {
            const output=form.querySelector('[data-cc-preview-source]');
            if (!output) return;
            const key=field('source').value;
            const youth=field('youth')?.value==='1'?'1':'0';
            const token=key+'/'+youth;
            if (token===lastSource) return;
            lastSource=token;
            previewRequest?.abort();
            previewRequest=new AbortController();
            output.replaceChildren();
            const detach=form.querySelector('[data-cc-detach]');
            if (detach) {
                detach.hidden=key!==detach.dataset.ccDetach;
                if (detach.hidden) field('detach').checked=false;
            }
            field('title').placeholder='';
            if (!key) return;
            try {
                const data=new FormData();
                for (const hidden of form.querySelectorAll('input[type=hidden]')) {
                    if (hidden.name==='calendar_id' || /^[a-f0-9]{32}$/i.test(hidden.name)) data.set(hidden.name,hidden.value);
                }
                data.set('matemate_task','calendar_preview');
                data.set('source',key);
                data.set('youth',youth);
                const result=await fetch(form.action,{method:'POST',body:data,signal:previewRequest.signal});
                const live=await result.json();
                if (token!==lastSource) return;
                field('title').placeholder=live.title;
                for (const text of [live.title,...live.days,live.sync]) {
                    const line=document.createElement('p');
                    line.textContent=text;
                    output.append(line);
                }
                if (live.link) {
                    const edit=document.createElement('a');
                    edit.href=live.link;
                    edit.textContent=live.label;
                    output.append(edit);
                }
            } catch (error) {
                if (error.name!=='AbortError' && token===lastSource) output.textContent=output.dataset.failed;
            }
        }
        function edit(event) {
            if (!form) return;
            const field = key => form.elements.namedItem('cc[' + key + ']');
            const panel = key => form.querySelector('[data-cc-panel="' + key + '"]');
            const source = Boolean(field('source')?.value);
            form.querySelector('[data-cc-origin]').hidden = !source;
            panel('local_dates').hidden = source;
            previewSource(field);
            if (field('visibility')) panel('publication').querySelector('fieldset').hidden = field('visibility').value !== 'groups';
            for (const picker of form.querySelectorAll('.mm-cc-picker')) {
                const query = picker.querySelector('input[type=search]').value.toLocaleLowerCase().trim();
                for (const option of picker.querySelectorAll('input[type=checkbox]')) {
                    option.parentNode.hidden = !option.checked && !option.parentNode.textContent.toLocaleLowerCase().includes(query);
                }
            }
            for (const venue of form.querySelectorAll('select[name$="[venue]"]')) {
                const address = form.elements.namedItem(venue.name.slice(0, -7) + (venue.name === 'cc[venue]' ? '[location]' : '[place]'));
                address.parentNode.hidden = venue.value !== 'custom' && !(venue.value === 'keep' && address.defaultValue);
            }
            const starts = form.querySelectorAll('input[name$="[start]"]');
            for (const start of starts) {
                const part = start.closest('fieldset');
                timing(part, start, event);
                const remove = part.querySelector('[data-cc-remove]');
                if (remove) remove.hidden = starts.length === 1;
            }
            if (starts.length === 1 && !form.querySelector('[data-cc-part]')) panel('more_parts').open = true;
            const repeat = field('repeat');
            if (repeat) {
                repeat.parentNode.hidden = starts.length !== 1;
                panel('more_parts').hidden = !!repeat.value;
                form.querySelector('[data-cc-rule]').hidden = !repeat.value;
                const byDate = field('limit_mode').value === 'through';
                field('count').parentNode.hidden = byDate;
                field('through').parentNode.hidden = !byDate;
                const output = form.querySelector('output');
                preview(output, starts[0].value, repeat.value, Number(field('interval').value),
                    byDate ? 367 : Number(field('count').value), byDate ? field('through').value : '');
            }
        }
        edit();
        root.addEventListener('input', form ? edit : event => {
            if (event.target.matches('[data-cc-search],[data-cc-group]')) updateList();
        });
        if (form) form.addEventListener('change', edit);
        root.addEventListener('click', async event => {
            const button = event.target.closest('button');
            if (!button) return;
            if (button.hasAttribute('data-cc-confirm') && !confirm(root.dataset.ccConfirmLabel + ' ' + button.dataset.ccConfirm)) event.preventDefault();
            if (button.hasAttribute('data-cc-remove')) {
                button.closest('fieldset').remove();
                edit();
            }
            if (button.hasAttribute('data-cc-add')) {
                const node = button.parentElement.querySelector('template').content.cloneNode(true);
                index++;
                node.querySelectorAll('[name]').forEach(field => field.name = field.name.replace('[INDEX]', '[' + index + ']'));
                button.before(node);
                edit();
                button.previousElementSibling.querySelector('input:not([type=hidden])')?.focus();
            }
            if (button.hasAttribute('data-cc-copy')) {
                feed.select();
                try { await navigator.clipboard.writeText(feed.value); } catch { feed.focus(); }
            }
        });
        filter();
    });
})();
