'use strict';
// Local simulated front end: no real AdSense requests, WordPress or external network.
const {test}=require('node:test'), assert=require('node:assert/strict'), fs=require('node:fs'), path=require('node:path');
const {chromium}=require('playwright');
const engine=fs.readFileSync(path.join(__dirname,'../assets/engine.js'),'utf8'), publicJS=fs.readFileSync(path.join(__dirname,'../assets/public.js'),'utf8');
const css=fs.readFileSync(path.join(__dirname,'../assets/public.css'),'utf8');
async function fixture(opts,run){
  const browser=await chromium.launch({...(process.env.CHROMIUM_PATH?{executablePath:process.env.CHROMIUM_PATH}:{}),args:['--no-sandbox']});
  try {
    const page=await browser.newPage();
    const config={endpoint:'/gate',mode:'soft',title:'Allow ads',message:'Please allow ads.',color:'#2859a6',analytics:true,sessionGuard:false,refreshLimit:5,viewLimit:20,managed:true,consentRequired:true,minGap:32,...opts.config};
    let submissions=[],loads=0;
    await page.route('**/*',async route=>{
      const url=route.request().url();
      if(url==='https://fixture.test/'){
        await route.fulfill({contentType:'text/html',body:'<!doctype html><html><head><style>'+css+'</style>'+ (opts.blocked?'<style>.adsbox,.ad-placement{display:none!important}</style>':'')+'</head><body><main><div class="sag-slot" data-sag-slot="1234567890" data-sag-format="auto"></div><button>Menu</button></main><script>window.SAG_CONFIG='+JSON.stringify(config)+'</script><script>'+engine+'</script><script>'+publicJS+'</script></body></html>'});
      }else if(url==='https://fixture.test/gate'){
        submissions.push(new URLSearchParams(route.request().postData()));
        if(opts.failGate){await route.fulfill({status:503,body:'Unavailable'});return;}
        await route.fulfill({json:{success:true,data:{allow:opts.allow!==false,publisher:'ca-pub-1234567890123456',audit:!!opts.audit,admin:!!opts.audit}}});
      }else if(url.startsWith('https://pagead2.googlesyndication.com/')){
        loads++;await route.fulfill({contentType:'application/javascript',body:'window.adsbygoogle=window.adsbygoogle||[];'});
      }else await route.abort();
    });
    const gateResponse=page.waitForResponse(r=>r.url()==='https://fixture.test/gate');
    await page.goto('https://fixture.test/');
    await gateResponse;
    await page.waitForTimeout(100);
    await run(page,submissions,()=>loads);
  }finally{await browser.close();}
}
test('blocked bait shows recovery, sends estimate, no ad requested',async()=>fixture({blocked:true},async(p,s,l)=>{
  await p.locator('dialog.sag-modal[open]').waitFor();assert.equal(s[0].get('state'),'blocked');
  const rect=await p.locator('dialog.sag-modal').boundingBox(),viewport=p.viewportSize();
  assert.ok(Math.abs(rect.x+rect.width/2-viewport.width/2)<3);
  assert.ok(Math.abs(rect.y+rect.height/2-viewport.height/2)<3);
  await p.evaluate(()=>window.SimpleAdGuard.grantConsent());assert.equal(l(),0);
  await p.getByRole('button',{name:'Dismiss'}).click();assert.equal(await p.locator('.sag-notice').count(),0);
}));
test('consent required, one request after consent, never duplicate',async()=>fixture({},async(p,s,l)=>{
  assert.equal(s[0].get('state'),'clear');assert.equal(await p.locator('ins.adsbygoogle').count(),0);
  await p.evaluate(()=>{window.SimpleAdGuard.grantConsent();window.SimpleAdGuard.grantConsent();});
  await p.locator('ins.adsbygoogle').waitFor({state:'attached'});await p.waitForTimeout(150);
  assert.equal(await p.locator('ins.adsbygoogle').count(),1);assert.equal(l(),1);
}));
test('denied gate withholds placement even with consent',async()=>fixture({allow:false,config:{consentRequired:false}},async(p,s,l)=>{
  await p.waitForTimeout(150);assert.equal(await p.locator('ins.adsbygoogle').count(),0);assert.equal(l(),0);
}));
test('admin audit is shown and managed ad stays withheld',async()=>fixture({audit:true,allow:false,config:{consentRequired:false}},async(p,s,l)=>{
  await p.locator('.sag-audit').waitFor();assert.equal(await p.locator('ins.adsbygoogle').count(),0);assert.equal(l(),0);
}));

test('blocked recovery stays visible even when permission endpoint fails',async()=>fixture({blocked:true,failGate:true},async(p,s,l)=>{
  await p.locator('.sag-notice').waitFor();
  assert.equal(s[0].get('state'),'blocked');
  await p.evaluate(()=>window.SimpleAdGuard.grantConsent());
  assert.equal(await p.locator('ins.adsbygoogle').count(),0);
  assert.equal(l(),0);
}));

test('recovery dialog closes with Escape',async()=>fixture({blocked:true},async(p)=>{
  await p.locator('dialog.sag-modal[open]').waitFor();
  await p.keyboard.press('Escape');
  await p.locator('.sag-notice').waitFor({state:'detached'});
  await p.getByRole('button',{name:'Menu'}).click();
}));
test('if a filter hides the modal, it is removed to avoid trapping the visitor',async()=>fixture({blocked:true},async(p)=>{
  await p.locator('dialog.sag-modal[open]').waitFor();
  await p.addStyleTag({content:'dialog.sag-modal{display:none!important}'});
  await p.locator('.sag-notice').waitFor({state:'detached'});
  await p.getByRole('button',{name:'Menu'}).click();
}));
test('official recovery mode does not also open a local popup',async()=>fixture({blocked:true,config:{mode:'off'}},async(p)=>{
  assert.equal(await p.locator('.sag-notice').count(),0);
}));
