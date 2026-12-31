// Recurrences follow calendar dates. Durations use elapsed minutes in the club zone.
for (const root of document.querySelectorAll('[data-schedule]')) {
    const {labels:L, zone, format, actual, players, states, revision, double, qual, shortened, whist} = JSON.parse(root.dataset.schedule);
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
    const formatter=new Intl.DateTimeFormat('en-GB',{
        timeZone:zone,year:'numeric',month:'2-digit',day:'2-digit',hour:'2-digit',minute:'2-digit',hourCycle:'h23'
    });
    function local(at) {
        const parts=Object.fromEntries(formatter.formatToParts(at*60000).map(p=>[p.type,p.value]));
        return {date:parts.year+'-'+parts.month+'-'+parts.day,time:parts.hour+':'+parts.minute};
    }
    const wallMinutes=({date,time})=>Date.parse(date)/60000+minutes(time);
    function instant(date,time) {
        if (!/^[1-9]\d{3}-\d\d-\d\d$/.test(date)) throw new RangeError(L.baddate);
        const wall=wallMinutes({date,time});
        // Check the offsets either side of a transition. A skipped or repeated start
        // cannot be represented unambiguously by the stored local clock alone.
        const offsets=new Set([wall-1440,wall+1440].map(at=>wallMinutes(local(at))-at));
        const hits=[...offsets].map(offset=>wall-offset).filter(at=>wallMinutes(local(at))===wall);
        if (hits.length!==1) throw new RangeError(L.badzone);
        return hits[0];
    }
    function finish(date,time,length) {
        if (!date || !time || !length) return '';
        const end=local(instant(date,time)+length);
        const delta=(Date.parse(end.date)-Date.parse(date))/86400000;
        return end.time+(delta===1?' ('+L.tomorrow+')':delta?' ('+end.date+')':'');
    }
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
        const rr=rotation || ['rr_fixed','rr_fixed_double','rr_random','single_rr','single_rr_double'].includes(formats());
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
        return ko()?offset()+Math.ceil(Math.log2(phase()?cut():n)):(n-1+n%2)*(['single_rr_double','rr_fixed_double'].includes(formats())?2:1);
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
        refreshWizard();
        updateDefaults();
        render();
    });
    const stats=element(root,'output');
    stats.setAttribute('aria-live','polite');
    const warning=element(root,'div');
    warning.setAttribute('role','alert');
    warning.tabIndex=-1;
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
    const actions=element(wizard,'div','','mm-plan-actions');
    button(actions,'calculate',()=>{
        manual.delete(duration);
        duration.value=estimate();
        refreshWizard();
    });
    function updateDefaults() {
        const time=registration?.value;
        let day=date(), first='';
        if (time && period?.validity.valid) {
            first=time;
            if (day) {
                try {
                    const opening=local(instant(day,time)+Number(period.value || 0));
                    day=opening.date;
                    first=opening.time;
                } catch (e) {
                    // Retain the offending time so that the wizard shows the validation message.
                    if (!(e instanceof RangeError)) throw e;
                }
            }
        }
        const single=revision===null && mode.value==='single';
        if (!manual.has(begin)) begin.value=first;
        if (!manual.has(start)) start.value=day;
        if (!manual.has(until)) until.value=single ? day : '';
        if (!manual.has(countField)) countField.value=target()||'';
        if (!manual.has(max)) max.value=single ? countField.value || 1 : 1;
        if (!manual.has(duration)) duration.value=estimate();
        refreshWizard();
    }
    for (const el of [registration,period,control]) {
        el?.addEventListener('input',updateDefaults);
        el?.addEventListener('change',updateDefaults);
    }
    const pause=input(options,'pause','number',0,null,{max:1440});
    const end=input(options,'end','time','',null,{caption:L.endlimit});
    const nextday=input(options,'nextday','checkbox',false);
    const lunch=input(options,'lunch','time',''),resume=input(options,'resume','time','');
    const repeat=input(options,'repeat',['daily','weekly','fortnight','monthly','ordinal','days','weeks'],'daily');
    const stride=input(options,'interval','number',1,null,{min:1,max:365});
    repeat.parentElement.className='mm-repeat';
    const repeatLabel=element(repeat.parentElement,'small');
    const weekdays=element(wizard,'div','','mm-weekdays');
    const checks=Array.from({length:7},(_,i)=>input(weekdays,'weekday','checkbox',false,null,{caption:weekday(iso('2027-01-04',i))}));
    const estimateEnd=element(wizard,'div','','mm-round-end');
    estimateEnd.setAttribute('role','status');
    const error=element(wizard,'div','','mm-plan-error');
    error.setAttribute('role','alert');
    error.tabIndex=-1;
    function fail(message) {
        preview.hidden=true;
        wizard.open=true;
        error.textContent=message;
        error.focus({preventScroll:true});
        error.scrollIntoView({block:'center'});
    }
    function refreshWizard() {
        error.textContent='';
        preview.hidden=true;
        const rule=repeat.value;
        repeatLabel.textContent=L[rule];
        weekdays.hidden=!['weekly','fortnight','weeks'].includes(rule);
        stride.parentElement.hidden=stride.disabled=!['days','weeks','monthly','ordinal'].includes(rule);
        stride.parentElement.firstChild.textContent=rule==='days'?L.daystep:rule==='weeks'?L.weekstep:L.monthstep;
        nextday.disabled=!end.value;
        if (!end.value) nextday.checked=false;
        try {
            const value=duration.validity.valid && finish(start.value,begin.value,+duration.value);
            estimateEnd.textContent=value ? L.estimate+' '+value+' · '+zone : '';
        } catch (e) {estimateEnd.textContent=e.message;}
    }
    wizard.append(actions);
    button(actions,'generate',()=>generate()).className='btn btn-primary';
    wizard.addEventListener('input',refreshWizard);
    const preview=element(root,'div','','mm-preview');
    updateDefaults();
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
    const review=element(root,'div','','mm-review');
    const confirmed=input(root,'confirm','checkbox',false,()=>sync(false));
    const describe = day => [
        day.date||L.pending,day.name,day.tentative?L.tentative:'',...day.times.map((t,i)=>{
            try {
                const end=finish(day.date,t,day.durations?.[i]);
                return end?t+'–'+end:t||L.untimed;
            } catch (e) {return t+' · '+e.message;}
        }),day.note,day.internal,
        ...(day.events||[]).map(e=>[L[e.kind],e.round||'',e.name,e.time,e.end,L[e.state],e.note,e.internal?L.private:''].filter(Boolean).join(' '))
    ].filter(Boolean).join(' · ');
    function validate(schedule) {
        let prev='', busyUntil=null;
        if (schedule.length>255 || schedule.flatMap(d=>d.times).length>255) return L.limit;
        for (const day of schedule) {
            if (!day.times.length && !day.events?.length) return L.invalid;
            if (day.date && (day.date<=prev || day.date<date())) return L.baddate;
            if (day.date) prev=day.date;
            let last='';
            for (const [i,time] of day.times.entries()) {
                if (!time) continue;
                if (time<=last) return L.badtime;
                last=time;
                if (day.date) {
                    const at=instant(day.date,time);
                    if (busyUntil!==null && at<busyUntil) return L.overlap;
                    busyUntil=at+(day.durations?.[i]||0);
                    if (local(busyUntil).date.length!==10) return L.baddate;
                }
            }
        }
        return '';
    }
    function sync(reset=true) {
        const count=target(), slots=days.flatMap(d=>d.times);
        const active=days.flatMap(d=>d.times.map(t=>[d.date,t])).slice(0,count||255);
        const missing=Math.max(0,count-slots.length)+active.filter(a=>!a[0]).length;
        const reserve=(count?Math.max(0,slots.length-count):0)+days.reduce((n,d)=>n+(d.events||[]).filter(e=>e.kind==='reserve').length,0);
        stats.textContent=[L.rounds+' '+(count||'?'),L.slots+' '+slots.length,L.missing+' '+missing,L.untimed+' '+active.filter(a=>!a[1]).length,L.reserve+' '+reserve].join(' · ');
        try {warning.textContent=validate(days);}
        catch (e) {warning.textContent=e.message;}
        if (reset) preview.hidden=true;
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
                if (day.durations) day.durations=Array.from({length:v},(_,j)=>day.durations[j]??null);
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
                if (day.durations) {
                    input(cell,'durationSlot','number',day.durations[j],v=>{
                        day.durations[j]=Number.isInteger(v) && v>=1 && v<=1440 ? v : null;
                        sync();
                    },{caption:L.duration,min:1,max:1440}).disabled=locked(r);
                }
                if (days.length>1 && !locked(r)) input(cell,'move',days.map((_,k)=>String(k+1)),i+1,to=>{
                    const dest=days[to-1];
                    const moved=day.times.splice(j,1)[0];
                    const duration=day.durations?.splice(j,1)[0]??null;
                    const position=to-1>i?0:dest.times.length;
                    if (dest.durations || duration) {
                        dest.durations??=Array(dest.times.length).fill(null);
                        dest.durations.splice(position,0,duration);
                    }
                    dest.times.splice(position,0,moved);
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
                const copy=structuredClone(day);
                delete copy.uid;
                for (const e of copy.events||[]) delete e.uid;
                days.splice(i+1,0,{...copy,date:''});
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
        const problem=validate(proposed);
        if (problem) return fail(problem);
        error.textContent='';
        preview.replaceChildren();
        preview.hidden=false;
        element(preview,'strong',L.proposal);
        const include=proposed.map(day=>{
            if (replace) return input(preview,'include','checkbox',true,null,{caption:describe(day)});
            element(preview,'p',describe(day));
        });
        button(preview,'apply',()=>{
            const chosen=replace ? proposed.filter((_,i)=>include[i].checked) : proposed;
            if (!chosen.length) return fail(L.nodate);
            days=chosen;
            render();
        }).focus();
        button(preview,'cancel',()=>preview.hidden=true);
    }
    function generate(index) {
        try {plan(index);}
        catch (e) {
            if (!(e instanceof RangeError)) throw e;
            fail(e.message);
        }
    }
    function plan(index) {
        const one=index!==undefined;
        const total=one?days[index].times.length:+countField.value;
        let remaining=total;
        const daily=one?remaining:+max.value, len=+duration.value, gap=+pause.value;
        const first=one?days[index].date:start.value;
        if (!first) return fail(L.nodate);
        if (!one && until.value && until.value<first) return fail(L.baddates);
        if (!remaining || !daily || !len || (!stride.disabled && !stride.value) || (!begin.value && (one || end.value || lunch.value)) || wizard.querySelector(':invalid')) return fail(L.invalid);
        if (!!lunch.value!==!!resume.value || lunch.value && lunch.value>=resume.value) return fail(L.badbreak);
        const proposed=[];
        const initial=new Date(first), firstDay=(initial.getUTCDay()+6)%7;
        const chosen=checks.some(c=>c.checked);
        function occurs(day,offset) {
            const dt=new Date(day), wd=(dt.getUTCDay()+6)%7;
            const week=Math.floor((offset+firstDay)/7);
            const same=wd===firstDay;
            const months=(dt.getUTCFullYear()-initial.getUTCFullYear())*12+dt.getUTCMonth()-initial.getUTCMonth();
            const interval=Number(stride.value);
            const selected=chosen?checks[wd].checked:same;
            switch (repeat.value) {
                case 'weekly': return selected;
                case 'fortnight': return selected && week%2===0;
                case 'weeks': return selected && week%Number(stride.value)===0;
                case 'monthly': return months%interval===0 && dt.getUTCDate()===initial.getUTCDate();
                case 'ordinal': return months%interval===0 && same && Math.ceil(dt.getUTCDate()/7)===Math.ceil(initial.getUTCDate()/7);
                case 'days': return offset%interval===0;
                default: return true;
            }
        }
        for (let offset=0;remaining && offset<100000;offset++) {
            const day=iso(first,offset);
            if (day.length!==10 || (!one && until.value && day>until.value)) break;
            if (!one && !occurs(day,offset)) continue;
            const later=one ? index>0 : proposed.length>0;
            const time=later && begin.value && !manual.has(begin) && registration?.value ? registration.value : begin.value;
            let at=time?instant(day,time):null;
            const limit=end.value?instant(nextday.checked?iso(day,1):day,end.value):Infinity;
            const stop=lunch.value?instant(day,lunch.value):Infinity;
            const restart=resume.value?instant(day,resume.value):Infinity;
            let count=0;
            while (remaining && count<daily) {
                if (time && at+len>stop && at<restart) at=restart;
                if (time && at+len>limit) break;
                const actual=time?local(at):{date:day,time:''};
                if (proposed.at(-1)?.date!==actual.date) proposed.push({date:actual.date,times:[],durations:[]});
                proposed.at(-1).times.push(actual.time);
                proposed.at(-1).durations.push(len);
                count++;
                remaining--;
                at+=len+gap;
            }
            if (!count || (one && remaining)) return fail(L.shortwindow);
            if (one) {
                const result=structuredClone(days);
                Object.assign(result[index],proposed[0]);
                result.splice(index+1,0,...proposed.slice(1));
                return propose(result,false);
            }
        }
        if (remaining) return fail(L.shortplan.replace('{found}',total-remaining).replace('{total}',total));
        propose(proposed,true);
    }
    function shiftDays(index,d,m,all) {
        const proposed=structuredClone(days);
        let round=0;
        if (!Number.isInteger(d) || Math.abs(d)>3650 || !Number.isInteger(m) || Math.abs(m)>1439) return fail(L.invalid);
        try {
            proposed.forEach((day,i)=>{
                const first=round+1;
                round+=day.times.length;
                if (i<index || (!all&&i!==index)) return;
                const base=day.date?iso(day.date,d):'';
                const dates=new Set();
                const shift=(time,frozen)=>{
                    if (frozen && d && base) throw new RangeError(L.locked);
                    if (!time) return time;
                    if (!base) {
                        const n=minutes(time)+(frozen?0:m);
                        if (n<0 || n>=1440) throw new RangeError(L.nodate);
                        return clock(n);
                    }
                    const moved=local(instant(base,time)+(frozen?0:m));
                    dates.add(moved.date);
                    return moved.time;
                };
                day.times=day.times.map((time,j)=>shift(time,locked(first+j)));
                for (const e of day.events||[]) {
                    e.time=shift(e.time,locked(e.round));
                    e.end=shift(e.end,locked(e.round));
                }
                // Never move untimed entries or split day notes/events implicitly.
                if (day.times.includes('') || day.events?.some(e=>!e.time)) dates.add(base);
                if (dates.size>1) throw new RangeError(L.split);
                day.date=dates.values().next().value??base;
            });
            propose(proposed,false);
        } catch (e) {
            if (!(e instanceof RangeError)) throw e;
            fail(e.message);
        }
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
            warning.focus({preventScroll:true});
            warning.scrollIntoView({block:'center'});
        }
    });
    render();
}
