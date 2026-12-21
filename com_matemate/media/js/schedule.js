// All dates are calendar days. UTC arithmetic keeps local wall clocks unchanged across DST.
for (const root of document.querySelectorAll('[data-schedule]')) {
    const {labels:L, format, actual, players, states, revision, double, qual, shortened, whist} = JSON.parse(root.dataset.schedule);
    const form = root.closest('form');
    const field = name => form.elements.namedItem(name);
    const output = field('round_days'), expected = field('expected_entries');
    const original = JSON.parse(output.value).days;
    let days = structuredClone(original);
    const date = () => field('event_date').value;
    const iso = (start, delta) => new Date(Date.parse(start) + delta * 86400000).toISOString().slice(0,10);
    const minutes = value => value ? Number(value.slice(0,2))*60 + Number(value.slice(3)) : 0;
    const clock = n => new Date(n*60000).toISOString().slice(11,16);
    const weekday = (day, length='long') => new Date(day).toLocaleDateString(L.locale,{weekday:length,timeZone:'UTC'});
    const element = (parent,tag,text='',cls='') => {
        const node=document.createElement(tag);
        node.className=cls;
        node.textContent=text;
        parent.append(node);
        return node;
    };
    const grid = p => element(p,'div','','mm-grid');
    function button(parent,key,action) {
        const b=element(parent,'button',L[key],'btn btn-outline-secondary btn-sm');
        b.type='button';
        b.dataset.cal=key;
        b.onclick=action;
        return b;
    }
    function input(p,key,type,value,change,options={}) {
        const label=element(p,'label',options.caption ?? L[key]);
        const select=Array.isArray(type);
        const el=element(label,select?'select':'input');
        el.dataset.cal=key;
        if (select) {
            el.className='form-select';
            for (const k of type) el.add(new Option(L[k]??k,k));
        } else {
            el.type=type;
            if (type!=='checkbox') el.className='form-control';
            else label.prepend(el);
            if (type==='number') {el.min=options.min??0; el.max=options.max??255;}
            if (type==='text') el.maxLength=options.max??500;
        }
        if (type==='checkbox') el.checked=!!value;
        else el.value=value??'';
        if (change) el.oninput=()=>change(type==='checkbox'?el.checked:type==='number'?el.valueAsNumber:el.value);
        return el;
    }
    const formats = () => field('format')?.value || format;
    const ko = () => ['team_ko','team_ko_random','single_ko','single_ko_double'].includes(formats());
    const size = () => players>1 ? players : expected?.valueAsNumber || 0;
    const setting = key => field('ko_rules['+key+']')?.value;
    const policy = () => double || setting('double');
    const phase = () => qual?.mode || setting('qualification');
    const cut = () => qual?.count || Number(setting('cut')) || 2;
    const offset = () => !phase() ? 0 : phase()==='rr' ? size()-1+size()%2 : qual?.rounds || Number(setting('qual_rounds')) || 0;
    function target() {
        const rotation=formats()==='monster_whist' && !(field('whist_short')?.checked ?? shortened);
        const rr=rotation || ['rr_fixed','rr_random','single_rr','single_rr_double'].includes(formats());
        if (expected) expected.closest('label').hidden=expected.disabled=!ko()&&!rr;
        if (actual) return actual;
        if (!ko()&&!rr) return field('rounds')?.valueAsNumber || 0;
        const n=size();
        if (n<2) return 0;
        if (rotation) return whist?.[n] || 0;
        if (ko() && policy()) {
            const entrants=phase()?Math.max(cut(),2):n;
            let upper=2**Math.floor(Math.log2(entrants-1)), lower=entrants-upper, rounds=1;
            while (upper>1 || lower>1) {
                if (lower>upper) lower=Math.ceil(lower/2);
                else { upper/=2; lower+=upper; }
                rounds++;
            }
            return offset()+rounds+1+Number(policy()==='reset');
        }
        return ko()?offset()+Math.ceil(Math.log2(phase()?cut():n)):(n-1+n%2)*(formats()==='single_rr_double'?2:1);
    }
    function title(n) {
        const count=target();
        if (count && n>count) return L.unused+' '+(n-count);
        if (ko() && !policy() && count && count-offset()<=31) {
            if (n<=offset()) return L.qualifier+' '+n;
            const entrants = phase()?cut():size();
            return n===offset()+1 && entrants<2**(count-offset()) ? L.prelim : L['ko'+(count-n+1)];
        }
        return L.round+' '+n;
    }
    const locked = n => ['started','done'].includes(states[n]);
    const modes=['single','individual','consecutive','recurring','partial'];
    const mode=input(root,'mode',modes,days.length?'individual':'single',()=>{
        wizard.open=['consecutive','recurring'].includes(mode.value);
        repeat.value=mode.value==='recurring'?'weekly':'daily';
        updateDefaults();
        render();
    });
    const stats=element(root,'output');
    stats.setAttribute('aria-live','polite');
    const warning=element(root,'div');
    warning.setAttribute('role','alert');
    const wizard=element(root,'details');
    element(wizard,'summary',L.wizard);
    const options=grid(wizard);
    const start=input(options,'start','date',date()), until=input(options,'until','date','');
    const countField=input(options,'roundsTotal','number',target()||'',null,{caption:L.rounds,min:1});
    const max=input(options,'max','number',1,null,{min:1});
    const begin=input(options,'timeFirst','time','',null,{caption:L.time});
    const registration=field('event_time'), period=field('registration_minutes');
    const duration=input(options,'duration','number',60,null,{min:1,max:1440});
    const control=field('time_control');
    const manual=new Set();
    for (const el of [start,until,countField,max,begin,duration]) {
        el.addEventListener('input',()=>{
            manual.add(el);
            if (el===countField) updateDefaults();
        });
    }
    function estimate() {
        // Match StrictRules::clock's 60-move classification, including Chess960.
        const text=(control?.value || '').trim().toLowerCase().replace(/\s+/g,'');
        const parts=text.match(/^(\d{1,3})(?:min\.?)?(?:\+(\d{1,3})(?:s|sec|sek)?)?$/);
        let base, increment;
        if (parts) {
            base=Number(parts[1]);
            increment=Number(parts[2] || 0);
        } else {
            // The component suggests e.g. 90/40 + 30/Rest + 30 s.
            const stages=text.match(/^((?:\d{1,3}\/[1-9]\d{0,2}\+)+)(\d{1,3})\/(?:rest|sd)(?:\+(\d{1,3})(?:s|sec|sek)?)?$/);
            if (!stages) return 60;
            base=Number(stages[2]);
            increment=Number(stages[3] || 0);
            for (const stage of stages[1].split('+').filter(Boolean)) base+=parseInt(stage,10);
        }
        const moves=base+increment>=60 ? 60 : 40;
        const value=Math.ceil(2*(base*60+moves*increment)/300)*5;
        return value>0 && value<=1440 ? value : 60;
    }
    button(wizard,'calculate',()=>{
        manual.delete(duration);
        duration.value=estimate();
    });
    function updateDefaults() {
        const time=registration?.value;
        const total=minutes(time)+Number(period?.value || 0);
        const valid=time && period?.validity.valid;
        const day=valid && date() ? iso(date(),Math.floor(total/1440)) : date();
        const single=revision===null && mode.value==='single';
        if (!manual.has(begin)) begin.value=valid ? clock(total) : '';
        if (!manual.has(start)) start.value=day;
        if (!manual.has(until)) until.value=single ? day : '';
        if (!manual.has(countField)) countField.value=target()||'';
        if (!manual.has(max)) max.value=single ? countField.value || 1 : 1;
        if (!manual.has(duration)) duration.value=estimate();
    }
    for (const el of [registration,period,control]) {
        el?.addEventListener('input',updateDefaults);
        el?.addEventListener('change',updateDefaults);
    }
    updateDefaults();
    const pause=input(options,'pause','number',0,null,{max:1440});
    const end=input(options,'end','time','');
    const lunch=input(options,'lunch','time',''),resume=input(options,'resume','time','');
    const repeat=input(options,'repeat',['daily','weekly','fortnight','monthly','ordinal','days','weeks'],'daily');
    const stride=input(options,'interval','number',1,null,{min:1,max:365});
    const weekdays=grid(wizard);
    const checks=Array.from({length:7},(_,i)=>input(weekdays,'weekday','checkbox',false,null,{caption:weekday(iso('2027-01-04',i))}));
    button(wizard,'generate',()=>generate());
    const list=element(root,'div');
    button(root,'add',()=>{
        const prev=days.at(-1)?.date;
        if (mode.value==='single' && !days.length) {
            days.push({date:start.value,times:Array(Math.max(1,Math.min(255,Math.floor(target()||1)))).fill('')});
            render();
            list.querySelector('[data-cal=time]').focus();
            return;
        }
        days.push({date:mode.value==='partial'?'':prev?iso(prev,1):start.value,times:['']});
        if (days.length>1 && mode.value==='single') mode.value='individual';
        render();
        list.lastChild.querySelector('input').focus();
    });
    button(root,'sort',()=>{ days.sort((a,b)=>(a.date||'z').localeCompare(b.date||'z')); render(); });
    const preview=element(root,'div','','mm-preview');
    preview.hidden=true;
    const review=element(root,'div','','mm-review');
    const confirmed=input(root,'confirm','checkbox',false,()=>sync(false));
    const describe = day => [
        day.date||L.pending,day.name,day.tentative?L.tentative:'',...day.times.map(t=>t||L.untimed),day.note,day.internal,
        ...(day.events||[]).map(e=>[L[e.kind],e.round||'',e.name,e.time,e.end,L[e.state],e.note,e.internal?L.private:''].filter(Boolean).join(' '))
    ].filter(Boolean).join(' · ');
    function sync(reset=true) {
        const count=target(), slots=days.flatMap(d=>d.times);
        const active=days.flatMap(d=>d.times.map(t=>[d.date,t])).slice(0,count||255);
        const missing=Math.max(0,count-slots.length)+active.filter(a=>!a[0]).length;
        const reserve=(count?Math.max(0,slots.length-count):0)+days.reduce((n,d)=>n+(d.events||[]).filter(e=>e.kind==='reserve').length,0);
        stats.textContent=[L.rounds+' '+(count||'?'),L.slots+' '+slots.length,L.missing+' '+missing,L.untimed+' '+active.filter(a=>!a[1]).length,L.reserve+' '+reserve].join(' · ');
        let prev='';
        warning.textContent='';
        for (const day of days) {
            if (!day.times.length && !day.events?.length) warning.textContent=L.invalid;
            if (day.date && (day.date<=prev || day.date<date())) warning.textContent=L.baddate;
            if (day.date) prev=day.date;
            let last='';
            for (const time of day.times) {
                if (time && time<=last) warning.textContent=L.badtime;
                if (time) last=time;
            }
        }
        if (slots.length>255 || days.length>255) warning.textContent=L.limit;
        if (reset) confirmed.checked=false;
        const changed=original.length>0 && JSON.stringify(original)!==JSON.stringify(days);
        confirmed.parentElement.hidden=!changed;
        confirmed.required=changed;
        review.textContent=changed ? L.change+'\n'+L.before+'\n'+original.map(describe).join('\n')+'\n'+L.proposal+'\n'+days.map(describe).join('\n') : '';
        output.value=JSON.stringify({days,revision,confirmed:confirmed.checked});
    }
    function render() {
        preview.hidden=true;
        list.replaceChildren();
        let n=0;
        days.forEach((day,i)=>{
            const card=element(list,'section','','mm-day');
            const heading=element(card,'strong');
            const caption=()=>heading.textContent=L.day+' '+(i+1)+' · '+(day.date?weekday(day.date):L.pending);
            caption();
            const top=grid(card);
            const first=n+1;
            const frozen=day.times.some((_,k)=>locked(first+k));
            input(top,'date','date',day.date,v=>{day.date=v;caption();sync();}).disabled=frozen;
            input(top,'rounds','number',day.times.length,v=>{
                if (!Number.isInteger(v)||v<0||v>255) return;
                day.times=Array.from({length:v},(_,j)=>day.times[j]??'');
                render();
                const el=list.children[i].querySelector('[data-cal=rounds]');
                el.focus();
            });
            const times=grid(card);
            day.times.forEach((time,j)=>{
                const r=++n;
                const cell=element(times,'div');
                input(cell,'time','time',time,v=>{day.times[j]=v;sync();},{caption:title(r)+(states[r]?' · '+L[states[r]]:'')}).disabled=locked(r);
                if (days.length>1 && !locked(r)) input(cell,'move',days.map((_,k)=>String(k+1)),i+1,to=>{
                    const dest=days[to-1];
                    day.times.splice(j,1);
                    if (to-1>i) dest.times.unshift(time); else dest.times.push(time);
                    if (!day.times.length && !day.events?.length && !day.name && !day.internal && !day.note) days.splice(i,1);
                    render();
                });
            });
            const meta=element(card,'details');
            element(meta,'summary',L.name+' · '+L.note+' · '+L.internal);
            for (const key of ['name','note','internal','tentative']) input(meta,key,key==='tentative'?'checkbox':'text',day[key],v=>{day[key]=v;sync();});
            for (const e of day.events||[]) eventFields(card,day,e);
            button(card,'event',()=>{
                (day.events??=[]).push({kind:'extra',name:'',time:'',end:'',state:'planned',internal:false});
                render();
            });
            button(card,'copy',()=>{
                days.splice(i+1,0,{...structuredClone(day),date:''});
                mode.value='individual';
                render();
                list.children[i+1].querySelector('input').focus();
            });
            button(card,'remove',()=>{days.splice(i,1);render();}).disabled=frozen;
            button(card,'fill',()=>generate(i)).disabled=frozen;
            const shift=element(card,'details');
            element(shift,'summary',L.shift);
            const d=input(shift,'delta','number',0,null,{min:-3650,max:3650});
            const m=input(shift,'minutes','number',0,null,{min:-1439,max:1439});
            const all=input(shift,'all','checkbox',false);
            button(shift,'proposal',()=>shiftDays(i,+d.value,+m.value,all.checked));
        });
        sync();
    }
    function eventFields(card,day,e) {
        const row=element(card,'div','','mm-event');
        const fields=grid(row);
        const kinds=['extra','reserve'];
        if (ko()) kinds.push('game','tie','armageddon','third','placement','qualifier','consolation','winners','losers','grand','reset');
        input(fields,'kind',kinds,e.kind,k=>{
            e.kind=k;
            e.round=kinds.indexOf(k)>1?1:0;
            e.state=['tie','armageddon','reset'].includes(k)?'conditional':'planned';
            render();
        });
        if (e.round) input(fields,'round','number',e.round,v=>{e.round=v;sync();},{min:1,max:255});
        for (const key of ['name','time','end','note','state','private']) {
            const prop=key==='private'?'internal':key;
            const type=key==='state'?['planned','conditional','after','tentative','cancelled']:key==='private'?'checkbox':['time','end'].includes(key)?'time':'text';
            input(fields,key,type,e[prop],v=>{e[prop]=v;sync();},{max:key==='name'?160:500}).required=key==='name'&&e.kind==='extra';
        }
        button(row,'remove',()=>{day.events.splice(day.events.indexOf(e),1);render();});
    }
    function propose(proposed,replace) {
        preview.replaceChildren();
        preview.hidden=false;
        element(preview,'strong',L.proposal);
        const include=proposed.map(day=>{
            if (replace) return input(preview,'include','checkbox',true,null,{caption:describe(day)});
            element(preview,'p',describe(day));
        });
        button(preview,'apply',()=>{
            days=replace ? proposed.filter((_,i)=>include[i].checked) : proposed;
            render();
        }).focus();
        button(preview,'cancel',()=>preview.hidden=true);
    }
    function generate(index) {
        const one=index!==undefined;
        let remaining=one?days[index].times.length:+countField.value;
        const daily=one?remaining:+max.value, len=+duration.value, gap=+pause.value;
        if (!remaining || !daily || !len || (!one && !start.value) || one&&!begin.value || wizard.querySelector(':invalid')
            || (!!lunch.value!==!!resume.value) || lunch.value && lunch.value>=resume.value) {
            wizard.open=true;
            warning.textContent=L.invalid;
            return;
        }
        const proposed=one?structuredClone(days):[];
        const initial=new Date(start.value), firstDay=(initial.getUTCDay()+6)%7;
        const chosen=checks.some(c=>c.checked);
        function occurs(day,offset) {
            const dt=new Date(day), wd=(dt.getUTCDay()+6)%7;
            const week=Math.floor((offset+firstDay)/7);
            const same=wd===firstDay;
            const selected=chosen?checks[wd].checked:same;
            switch (repeat.value) {
                case 'weekly': return selected;
                case 'fortnight': return selected && week%2===0;
                case 'weeks': return selected && week%Number(stride.value)===0;
                case 'monthly': return dt.getUTCDate()===initial.getUTCDate();
                case 'ordinal': return same && Math.ceil(dt.getUTCDate()/7)===Math.ceil(initial.getUTCDate()/7);
                case 'days': return offset%Number(stride.value)===0 && (!chosen||selected);
                default: return !chosen||selected;
            }
        }
        for (let offset=0;remaining && offset<100000;offset++) {
            const day=one?days[index].date:iso(start.value,offset);
            if (!one && until.value && day>until.value) break;
            if (!one && !occurs(day,offset)) continue;
            const times=[];
            // Only day one has registration. An explicit wizard override applies to every day.
            const later=one ? index>0 : proposed.length>0;
            let at=minutes(later && begin.value && !manual.has(begin) ? registration.value : begin.value);
            while (remaining && times.length<daily) {
                if (begin.value) {
                    if (lunch.value && at+len>minutes(lunch.value) && at<minutes(resume.value)) at=minutes(resume.value);
                    if (at+len>(end.value?minutes(end.value):1440)) break;
                }
                times.push(begin.value?clock(at):'');
                remaining--;
                at+=len+gap;
            }
            if (!times.length || (one && remaining)) {warning.textContent=L.invalid;return;}
            if (one) proposed[index].times=times;
            else proposed.push({date:day,times});
        }
        if (!proposed.length) {warning.textContent=L.invalid;return;}
        propose(proposed,!one);
    }
    function shiftDays(index,d,m,all) {
        const proposed=structuredClone(days);
        let round=0;
        const shift=time=>{
            if (!time) return time;
            const n=minutes(time)+m;
            if (n<0 || n>=1440) throw new RangeError();
            return clock(n);
        };
        try {
            proposed.forEach((day,i)=>{
                const first=round+1;
                round+=day.times.length;
                if (i<index || (!all&&i!==index)) return;
                if (d && day.date) {
                    if (day.times.some((_,k)=>locked(first+k))) throw new Error();
                    day.date=iso(day.date,d);
                }
                day.times=day.times.map((time,j)=>locked(first+j)?time:shift(time));
                for (const e of day.events||[]) if (!locked(e.round)) {
                    e.time=shift(e.time);
                    e.end=shift(e.end);
                }
            });
        } catch (error) {
            warning.textContent=error instanceof RangeError?L.badtime:L.locked;
            return;
        }
        propose(proposed,false);
    }
    for (const key of ['format','rounds','expected_entries','event_date','whist_short','ko_rules[qualification]','ko_rules[cut]','ko_rules[qual_rounds]','ko_rules[double]']) {
        const update=()=>{
            updateDefaults();
            render();
        };
        field(key)?.addEventListener('input',update);
        field(key)?.addEventListener('change',update);
    }
    form.addEventListener('submit',event=>{
        sync(false);
        if (warning.textContent) {
            event.preventDefault();
            root.closest('details').open=true;
            warning.scrollIntoView({block:'center'});
        }
    });
    render();
}
