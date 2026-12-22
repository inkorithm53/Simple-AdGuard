(function(root,factory){
  var api=factory();
  if(typeof module==='object'&&module.exports) module.exports=api;
  else root.SAGEngine=api;
})(typeof globalThis!=='undefined'?globalThis:this,function(){
  'use strict';
  function assess(previous,path,now,refreshLimit,viewLimit){
    var state=previous&&typeof previous==='object'?previous:{};
    var entries=Array.isArray(state.entries)?state.entries.filter(function(e){
      return Array.isArray(e)&&typeof e[0]==='number'&&e[0]<=now&&e[0]>now-60000&&typeof e[1]==='string';
    }).slice(-100):[];
    entries.push([now,path]);
    var cooldown=typeof state.until==='number'&&state.until>now?Math.min(state.until,now+300000):0;
    var reason='';
    if(entries.filter(function(e){return e[1]===path;}).length>=refreshLimit) reason='refresh';
    else if(entries.length>=viewLimit) reason='volume';
    else if(cooldown) reason='cooldown';
    if(reason==='refresh'||reason==='volume') cooldown=now+300000;
    return {reason:reason,state:{entries:entries,until:cooldown}};
  }
  function classify(dimensions,visible){
    if(!visible||!dimensions||!dimensions.control) return 'unknown';
    return dimensions.bait?'clear':'blocked';
  }
  function evaluateSignals(control, baits, pageVisible, loaderFailures){
    if(!pageVisible||!control||!Array.isArray(baits)||!baits.length)return 'unknown';
    var hidden=baits.filter(function(v){return v===false;}).length;
    if(hidden>=2||(hidden===1&&loaderFailures>0))return 'blocked';
    if(hidden||loaderFailures>0)return 'unknown';
    return 'clear';
  }
  return {assess:assess,classify:classify,evaluateSignals:evaluateSignals};
});
