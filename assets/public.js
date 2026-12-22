(function(){
  'use strict';
  var c=window.SAG_CONFIG, engine=window.SAGEngine;
  if(!c||!engine) return;
  var started=false, consent=window.SimpleAdGuardConsentGranted===true, gate=null, state='unknown';
  var prefix='sag:'+c.endpoint+':';
  var slots=[], scan=null, gateStatus='Not needed';
  function get(key){try{return JSON.parse(sessionStorage.getItem(prefix+key)||'null');}catch(e){return null;}}
  function put(key,value){try{sessionStorage.setItem(prefix+key,JSON.stringify(value));}catch(e){}}
  function detect(){
    return new Promise(function(resolve){
      if(document.visibilityState==='hidden'||!document.body){scan=null;resolve('unknown');return;}
      var control=document.createElement('div');
      var baits=['adsbox ad-banner','ad-placement advertisement','adsbygoogle-test ad-unit'].map(function(classes){
        var el=document.createElement('div');el.className=classes;return el;
      });
      var nodes=[control].concat(baits);
      nodes.forEach(function(el){
        el.setAttribute('aria-hidden','true');
        el.style.cssText='position:absolute;left:-10000px;top:0;width:10px;height:10px;pointer-events:none;';
        document.body.append(el);
      });
      function visible(el){
        var style=getComputedStyle(el);
        return el.isConnected&&el.offsetHeight>0&&el.offsetWidth>0&&style.display!=='none'&&style.visibility!=='hidden'&&style.visibility!=='collapse'&&style.opacity!=='0';
      }
      setTimeout(function(){
        try{
          var failures=Number(window.SAGLoaderFailures)||0;
          scan={control:visible(control),baits:baits.map(visible),failures:failures};
          resolve(engine.evaluateSignals(scan.control,scan.baits,document.visibilityState!=='hidden',failures));
        }catch(e){scan=null;resolve('unknown');}
        finally{nodes.forEach(function(el){el.remove();});}
      },500);
    });
  }
  function btn(label,handler){
    var b=document.createElement('button');b.type='button';b.textContent=label;b.addEventListener('click',handler);return b;
  }
  function prompt(){
    if(c.mode==='off'||c.adminHint||document.querySelector('.sag-notice'))return;
    var signal=state==='blocked'||(state==='unknown'&&scan&&scan.control&&(scan.failures>0||scan.baits.includes(false)));
    if(!signal)return;
    var panel=document.createElement('dialog');
    var nativeModal=typeof panel.showModal==='function';
    if(!nativeModal)panel=document.createElement('section');
    panel.className='sag-notice '+(nativeModal?'sag-modal':'sag-inline-fallback');
    panel.style.setProperty('--sag-accent',c.color);
    panel.setAttribute('aria-labelledby','sag-notice-title');
    var title=document.createElement('h2');title.id='sag-notice-title';title.textContent=state==='blocked'?c.title:'Advertising may be unavailable';
    var msg=document.createElement('p');msg.textContent=state==='blocked'?c.message:'A browser setting, extension or network problem may be affecting advertising. If you use an ad blocker, consider allowing ads on this site.';
    var feedback=document.createElement('p');feedback.setAttribute('aria-live','polite');
    var actions=document.createElement('div');actions.className='sag-actions';
    var visibilityTimer=null;
    function cleanup(){
      if(visibilityTimer!==null){clearInterval(visibilityTimer);visibilityTimer=null;}
      panel.remove();
    }
    function close(){
      if(nativeModal&&panel.open&&panel.isConnected)panel.close();
      cleanup();
    }
    var check=btn('Check again',function(){
      check.disabled=true;
      detect().then(function(next){
        check.disabled=false;
        feedback.textContent=next==='clear'?'No blocking signal detected. You can refresh normally when ready.':'The check is still inconclusive or indicates possible blocking. Review browser settings if you wish.';
      });
    });
    actions.append(check);
    if(/^https?:\/\//i.test(c.donation)){
      var link=document.createElement('a');link.href=c.donation;link.textContent='Make a donation';link.rel='noopener noreferrer';actions.append(link);
    }
    var dismiss=btn('Dismiss',close);
    dismiss.setAttribute('autofocus','');
    actions.append(dismiss);
    panel.append(title,msg,actions,feedback);
    if(nativeModal){
      // Native modal supplies focus management, Escape and background inertness.
      panel.addEventListener('close',cleanup,{once:true});
      document.body.append(panel);
      try{panel.showModal();}
      catch(e){
        cleanup();
        nativeModal=false;
        var fallback=document.createElement('section');
        fallback.className='sag-notice sag-inline-fallback';
        fallback.style.setProperty('--sag-accent',c.color);
        fallback.setAttribute('aria-labelledby','sag-notice-title');
        fallback.append(title,msg,actions,feedback);
        panel=fallback;
      }
      if(nativeModal){
        // Never leave an invisible modal trapping the visitor if a style or
        // extension hides it. Do not attempt to counteract the hiding rule.
        function verifyVisible(){
          if(!panel.open||!panel.isConnected){close();return false;}
          var style=getComputedStyle(panel);
          var backdropHidden=style.display==='none'||style.visibility==='hidden'||style.visibility==='collapse'||Number(style.opacity)===0;
          if(backdropHidden||!panel.getClientRects().length||panel.offsetWidth===0||panel.offsetHeight===0){close();return false;}
          return true;
        }
        if(verifyVisible())visibilityTimer=setInterval(verifyVisible,300);
        return;
      }
    }
    var main=document.querySelector('main,[role="main"]')||document.body;
    main.prepend(panel);
  }
  function audit(){
    if(!c.auditHint&&(!gate||!gate.audit)) return;
    var panel=document.createElement('details');panel.className='sag-audit';
    var summary=document.createElement('summary');summary.textContent='Simple AdGuard diagnostics and placement audit (administrators only)';panel.append(summary);
    var list=document.createElement('ul');panel.append(list);
    function note(t){var li=document.createElement('li');li.textContent=t;list.append(li);}
    note('Detection result: '+state+' (a heuristic, not proof of ad loading).');
    note(scan?'Control visible: '+scan.control+'; hidden test elements: '+scan.baits.filter(function(v){return !v;}).length+'/'+scan.baits.length+'; observed Google loader errors: '+scan.failures:'Detection unavailable (hidden tab or missing page elements).');
    note('Permission/report endpoint: '+gateStatus);
    var scripts=Array.from(document.scripts).filter(function(s){return /\/pagead\/js\/adsbygoogle\.js(?:\?|$)/.test(s.src);});
    note('AdSense loader elements: '+scripts.length+(scripts.length>1?' (review duplicate installation)':''));
    var ads=Array.from(document.querySelectorAll('.sag-slot, ins.adsbygoogle')).filter(function(el){return !el.matches('ins.adsbygoogle')||!el.closest('.sag-slot');});
    var controls=Array.from(document.querySelectorAll('button, a[href], input, select, textarea, [role="button"]')).slice(0,1500);
    var warnings=0;
    ads.slice(0,100).forEach(function(ad,i){
      var r=ad.getBoundingClientRect();
      if(!r.width||!r.height)return;
      var nearest=Infinity;
      controls.forEach(function(control){
        if(ad.contains(control)||control.contains(ad))return;
        var b=control.getBoundingClientRect();if(!b.width||!b.height)return;
        var dx=Math.max(0,r.left-b.right,b.left-r.right),dy=Math.max(0,r.top-b.bottom,b.top-r.bottom);
        nearest=Math.min(nearest,Math.sqrt(dx*dx+dy*dy));
      });
      if(nearest<c.minGap){warnings++;note('Placement '+(i+1)+' is approximately '+Math.round(nearest)+'px from a page control; review spacing.');}
    });
    note('Visible placement scan: '+ads.length+' candidate elements; '+warnings+' proximity warnings. Dynamic ads, iframe content and later layout changes may not be covered.');
    document.body.append(panel);
  }
  function loadAds(){
    if(!gate||!gate.allow||!consent||state!=='clear'||!/^ca-pub-[0-9]{16}$/.test(gate.publisher))return;
    var pending=slots.filter(function(el){return el.isConnected&&!el.dataset.sagRequested;});
    if(!pending.length)return;
    var scripts=Array.from(document.scripts).filter(function(el){return /\/pagead\/js\/adsbygoogle\.js(?:\?|$)/.test(el.src);});
    if(scripts.length>1)return;
    if(scripts.length){
      try{
        var client=new URL(scripts[0].src,location.href).searchParams.get('client');
        if(client&&client!==gate.publisher)return;
      }catch(e){return;}
    }else{
      var script=document.createElement('script');script.async=true;
      script.src='https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client='+encodeURIComponent(gate.publisher);
      script.crossOrigin='anonymous';document.head.append(script);
    }
    pending.forEach(function(el){
      if(!/^[0-9]{1,20}$/.test(el.dataset.sagSlot))return;
      el.dataset.sagRequested='1';
      var ins=document.createElement('ins');ins.className='adsbygoogle';ins.style.display='block';
      ins.dataset.adClient=gate.publisher;ins.dataset.adSlot=el.dataset.sagSlot;
      ins.dataset.adFormat=['auto','rectangle','horizontal','vertical'].includes(el.dataset.sagFormat)?el.dataset.sagFormat:'auto';
      ins.dataset.fullWidthResponsive='true';el.append(ins);
      try{(window.adsbygoogle=window.adsbygoogle||[]).push({});}catch(e){/* Never retry or refresh an ad request. */}
    });
  }
  window.SimpleAdGuard={
    grantConsent:function(){consent=true;loadAds();},
    revokeConsent:function(){consent=false;}
  };
  if(!c.consentRequired)consent=true;
  async function start(){
    if(started)return;started=true;
    slots=Array.from(document.querySelectorAll('.sag-slot[data-sag-slot]'));
    if(!slots.length&&!c.analytics&&!c.auditHint&&c.mode==='off'&&!c.sessionGuard)return;
    var risk='',recovered=false;
    if(c.sessionGuard){
      var result=engine.assess(get('traffic'),location.pathname,Date.now(),c.refreshLimit,c.viewLimit);
      risk=result.reason;put('traffic',result.state);
    }
    if(!slots.length&&!c.analytics&&!c.auditHint&&c.mode==='off')return;
    state=await detect();
    // A recovery notice does not require the permission or analytics endpoint.
    prompt();
    if(!slots.length&&!c.analytics&&!c.auditHint)return;
    if(c.analytics){
      var prev=get('lastBlock');recovered=state==='clear'&&prev===true;
      if(state!=='unknown')put('lastBlock',state==='blocked');
    }
    var data=new URLSearchParams({action:'sag_gate',state:state,risk:risk,recovered:recovered?'1':'0',slot:slots.length?'1':'0'});
    gateStatus='Unavailable';
    try{
      var response=await fetch(c.endpoint,{method:'POST',credentials:'same-origin',cache:'no-store',headers:{'Content-Type':'application/x-www-form-urlencoded;charset=UTF-8'},body:data});
      if(response.ok){
        var result=await response.json();
        if(result.success&&result.data){gate=result.data;gateStatus='Responding';}
      }else gateStatus='HTTP '+response.status;
    }catch(e){gateStatus='Request failed';}
    // Fail closed for managed requests without permission; the support notice remains.
    loadAds();
    audit();
  }
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start,{once:true});else start();
})();
