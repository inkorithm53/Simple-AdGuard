'use strict';
const test=require('node:test'), assert=require('node:assert/strict'), e=require('../assets/engine.js');
test('normal navigation stays unflagged',()=>assert.equal(e.assess(null,'/a',10000,5,20).reason,''));
test('same path repeated triggers refresh signal',()=>{
  let state=null,r;for(let i=0;i<5;i++){r=e.assess(state,'/a',100000+i*1000,5,20);state=r.state;}
  assert.equal(r.reason,'refresh');assert.equal(e.assess(state,'/b',170000,5,20).reason,'cooldown');
  assert.equal(e.assess(state,'/b',500000,5,20).reason,'');
});
test('distinct paths trigger volume',()=>{
  let state=null,r;for(let i=0;i<20;i++){r=e.assess(state,'/'+i,100000+i*1000,5,20);state=r.state;}
  assert.equal(r.reason,'volume');
});
test('expired and malformed records are ignored',()=>{
  assert.equal(e.assess({entries:[[1,'/x'],null,['bad','/x'],[9999999,'/x']]},'/x',100000,3,5).state.entries.length,1);
});
test('bait classification handles unknown control and hidden document',()=>{
  assert.equal(e.classify({control:true,bait:false},true),'blocked');
  assert.equal(e.classify({control:true,bait:true},true),'clear');
  assert.equal(e.classify({control:false,bait:false},true),'unknown');
  assert.equal(e.classify({control:true,bait:true},false),'unknown');
});

test('multiple independent hidden elements indicate likely blocking',()=>{
  assert.equal(e.evaluateSignals(true,[false,false,true],true,0),'blocked');
  assert.equal(e.evaluateSignals(true,[false,true,true],true,0),'unknown');
  assert.equal(e.evaluateSignals(true,[true,true,true],true,0),'clear');
});
test('existing loader error alone is inconclusive; combined evidence indicates likely blocking',()=>{
  assert.equal(e.evaluateSignals(true,[true,true,true],true,1),'unknown');
  assert.equal(e.evaluateSignals(true,[false,true,true],true,1),'blocked');
  assert.equal(e.evaluateSignals(false,[false,false,false],true,1),'unknown');
  assert.equal(e.evaluateSignals(true,[false,false,false],false,1),'unknown');
});
