(() => {
    const root = document.getElementById('os-chat');
    if (!root) return;
    const panel = root.querySelector('.os-chat-panel'), launch = root.querySelector('.os-chat-launch');
    const thread = root.querySelector('.os-chat-thread'), form = root.querySelector('form'), input = form.querySelector('input');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    let busy = false;
    function message(text, user = false) {
        const item = document.createElement('div');
        item.className = 'os-chat-msg' + (user ? ' user' : '');
        item.textContent = text; thread.append(item); thread.scrollTop = thread.scrollHeight;
        return item;
    }
    function welcome() { message('Xin chào! Mình có thể giúp bạn tìm sản phẩm theo nhu cầu, ngân sách và kiểm tra đơn hàng.'); }
    function open(value) { panel.hidden = !value; launch.setAttribute('aria-expanded', String(value)); if (value) input.focus(); else launch.focus(); }
    launch.addEventListener('click', () => open(panel.hidden));
    root.querySelector('[data-chat-close]').addEventListener('click', () => open(false));
    root.addEventListener('keydown', e => { if(e.key==='Escape'&&!panel.hidden) open(false); });
    function lock(value) { busy=value; form.querySelector('button').disabled=value; root.querySelectorAll('.os-chat-quick button,[data-chat-reset]').forEach(b=>b.disabled=value); }
    async function request(url, method, body) {
        const r = await fetch(url, {method, credentials:'same-origin', headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf},body:body?JSON.stringify(body):undefined});
        if(!r.ok) throw new Error(r.status===429?'Bạn gửi quá nhanh, hãy thử lại sau ít phút.':r.status===419?'Phiên đã hết hạn, hãy tải lại trang.':'Trợ lý chưa thể phản hồi. Vui lòng thử lại.');
        return r.json();
    }
    function link(parent, label, url, product) {
        try {
            const u=new URL(url,location.href); if(u.origin!==location.origin) return;
            const a=document.createElement('a');a.className='os-chat-card';a.href=u.href;
            const title=document.createElement('strong');title.textContent=label;a.append(title);
            if(product){const price=document.createElement('span');price.textContent=Number(product.price).toLocaleString('vi-VN')+' ₫';a.append(price);const desc=document.createElement('small');desc.textContent=(product.stock>0?'Còn '+product.stock+' sản phẩm':'Hết hàng')+' · '+(product.description||product.category||'Xem chi tiết');a.append(desc);}
            parent.append(a);
        }catch(_){}
    }
    async function send(text) {
        text=text.trim();if(!text||busy)return;
        message(text,true);input.value='';lock(true);const pending=message('Đang tìm thông tin…');
        try {const data=await request(root.dataset.ask,'POST',{message:text});pending.remove();
            const item=message(data.reply||'Chưa có câu trả lời.');
            for(const p of data.products||[])link(item,p.name,p.url,p);
            for(const l of data.links||[])link(item,l.label,l.url);
            const mode=document.createElement('small');mode.className='os-chat-mode';mode.textContent=data.mode==='ai'?'AI Gemini · dữ liệu cửa hàng':'Tra cứu nội bộ · dữ liệu cửa hàng';item.append(mode);
        } catch(e){pending.textContent=e.message;} finally {lock(false);thread.scrollTop=thread.scrollHeight;input.focus();}
    }
    form.addEventListener('submit',e=>{e.preventDefault();send(input.value);});
    root.querySelectorAll('.os-chat-quick button').forEach(b=>b.addEventListener('click',()=>send(b.textContent)));
    root.querySelector('[data-chat-reset]').addEventListener('click',async()=>{if(busy)return;lock(true);try{await request(root.dataset.reset,'DELETE');thread.replaceChildren();welcome();}catch(e){message(e.message);}finally{lock(false);}});
    welcome();
})();
