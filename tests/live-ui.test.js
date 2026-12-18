const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const script = name => fs.readFileSync(path.join(__dirname,'../assets',name),'utf8');

test('inbox refresh serializes requests and updates history and unread previews', async () => {
    const thread = {innerHTML:'Previous',scrollTop:0,scrollHeight:300,clientHeight:100,contains:() => false};
    const peers = {innerHTML:'Names',contains:() => false};
    const status = {textContent:''};
    const form = {action:'/refresh',hasAttribute:() => false,addEventListener() {}};
    const nodes = {'#message-thread':thread,'#message-refresh':form,'#message-peers':peers,'#message-status':status};
    let callback;
    let respond;
    let requests = 0;
    vm.runInNewContext(script('messages.js'),{
        document:{querySelector: selector => nodes[selector],addEventListener() {}},
        FormData:class { constructor(value) { assert.equal(value,form); } },
        fetch: (route,options) => {
            assert.equal(route,'/refresh');
            assert.equal(options.method,'POST');
            requests++;
            return new Promise(resolve => { respond = resolve; });
        },
        setInterval: handler => { callback = handler; },
    });
    assert.equal(requests,1);
    await callback();
    assert.equal(requests,1);
    respond({ok:true,json:async () => ({thread:'New messages',peers:'Updated conversations'})});
    await new Promise(setImmediate);
    assert.equal(thread.innerHTML,'New messages');
    assert.equal(peers.innerHTML,'Updated conversations');
    const pending = callback();
    respond({ok:false});
    await pending;
    assert.match(status.textContent,/Could not refresh/);
});

test('drafts restore per account and community, persist edits and clear after publish', () => {
    const memory = new Map([['vexa:post:4-2','{"title":"Saved title","visibility":"members"}']]);
    const fields = [{name:'title',value:'',tagName:'INPUT'},{name:'visibility',value:'members',tagName:'SELECT',options:[{value:'members'}]}];
    const listeners = {};
    const form = {dataset:{postDraft:'4-2'},querySelectorAll:() => fields,addEventListener:(name,fn) => { listeners[name] = fn; }};
    const clear = {hidden:true,addEventListener:(name,fn) => { listeners[name] = fn; }};
    const status = {textContent:''};
    const nodes = {'[data-post-draft]':form,'#clear-draft':clear,'#draft-status':status};
    const storage = {getItem:key => memory.get(key),setItem:(key,value) => memory.set(key,value),removeItem:key => memory.delete(key)};
    vm.runInNewContext(script('drafts.js'),{document:{querySelector:selector => nodes[selector]},localStorage:storage});
    assert.equal(fields[0].value,'Saved title');
    fields[0].value = 'Updated';
    listeners.input();
    assert.equal(JSON.parse(memory.get('vexa:post:4-2')).title,'Updated');
    listeners.click();
    assert.equal(memory.has('vexa:post:4-2'),false);
    assert.equal(fields[0].value,'');
    memory.set('vexa:post:4-2','{"title":"Published"}');
    memory.set('vexa:post:5-2','{"title":"Other account"}');
    nodes['[data-post-draft]'] = null;
    nodes['[data-published-draft]'] = {dataset:{publishedDraft:'4-2'}};
    vm.runInNewContext(script('drafts.js'),{document:{querySelector:selector => nodes[selector]},localStorage:storage});
    assert.equal(memory.has('vexa:post:4-2'),false);
    assert.equal(memory.has('vexa:post:5-2'),true);
});
