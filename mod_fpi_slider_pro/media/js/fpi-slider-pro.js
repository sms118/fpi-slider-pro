/* FPI Slider Pro 13.0.3 - interaction and media reliability hardening */
(function(){
'use strict';
class FpiSliderPro{
 constructor(el){
  this.el=el; this.track=el.querySelector('.fpi-slider-pro__track'); this.slides=[...el.querySelectorAll('.fpi-slider-pro__slide')];
  this.invalid=!this.track;
  this.prevBtn=el.querySelector('.fpi-slider-pro__nav--prev'); this.nextBtn=el.querySelector('.fpi-slider-pro__nav--next');
  this.dots=[...el.querySelectorAll('.fpi-slider-pro__dot,.fpi-slider-pro__thumb')]; this.progressBar=el.querySelector('.fpi-slider-pro__progress-bar');
  this.fraction=el.querySelector('.fpi-slider-pro__fraction'); this.playBtn=el.querySelector('[data-fpi-action="playpause"]'); this.fsBtn=el.querySelector('[data-fpi-action="fullscreen"]');
  this.count=this.slides.length; this.configuredAutoplay=el.dataset.autoplay==='1'; this.random=el.dataset.random==='1'; this.mode=el.dataset.mode||'slider'; this.loop=el.dataset.loop!=='0'; this.autoplay=this.configuredAutoplay; this.videoAutoplay=el.dataset.videoAutoplay==='1';
  this.speed=Math.max(1000,parseInt(el.dataset.speed,10)||5000); this.transition=Math.max(100,parseInt(el.dataset.transition,10)||800);
  const num=(value,fallback)=>{const n=Number.parseFloat(value);return Number.isFinite(n)?n:fallback;};
  this.per=Math.max(1,Math.min(5,num(el.dataset.per,1)));
  this.perTablet=Math.max(1,Math.min(4,num(el.dataset.perTablet,Math.min(this.per,2))));
  this.perMobile=Math.max(1,Math.min(2,num(el.dataset.perMobile,1)));
  this.space=Math.max(0,Math.min(80,num(el.dataset.space,0)));
  this.spaceTablet=Math.max(0,Math.min(60,num(el.dataset.spaceTablet,this.space)));
  this.spaceMobile=Math.max(0,Math.min(40,num(el.dataset.spaceMobile,this.space)));
  this.mousewheel=el.dataset.mousewheel==='1'; this.hoverPause=el.dataset.hoverpause!=='0'; this.drag=el.dataset.drag!=='0'; this.parallax=el.dataset.parallax==='1'; this.split=el.dataset.split==='1';
  this.idx=0; this.maxStart=0; this.timer=null; this.progressRaf=0; this.paused=false; this.userPaused=false; this.visible=true; this.reducedMotion=window.matchMedia?.('(prefers-reduced-motion: reduce)').matches===true; this.lastWheel=0; this.rtl=el.dir==='rtl'; this.raf=0; this.resizeTimer=0; this.dead=false; this.preloaded=new Set(); this.pointer={active:false,start:0,last:0,startSecondary:0,axis:null,moved:false,pointerId:null,touchId:null,startedAt:0}; this.layoutRaf=0; this.nativePointer=typeof window.PointerEvent==='function'; this.mediaQuery=null; this._fsChange=null;
  if(this.reducedMotion){this.autoplay=false; this.transition=0; this.el.style.setProperty('--fpi-trans','0ms');}
  if(this.count && !this.invalid)this.init();
  else if(this.el){this.el.classList.add('fpi-slider-pro--runtime-error');}
 }
 init(){
  const a=this.el.querySelector('.fpi-slider-pro__slide--active'); this.idx=Math.max(0,a?this.slides.indexOf(a):0);
  this.setSlideState();
  this._prev=()=>this.prev(); this._next=()=>this.next(); this._key=e=>this.onKey(e); this._enter=()=>{if(this.autoplay&&this.hoverPause&&this.timer)this.pause(false)}; this._leave=()=>{if(this.autoplay&&this.hoverPause&&!this.userPaused)this.resume(false)};
  this._vis=()=>{if(document.hidden){this.pause(false);return;}if(this.visible&&this.autoplay&&!this.userPaused&&!this.el.contains(document.activeElement))this.resume(false);}; this._focusIn=()=>{if(this.autoplay&&!this.userPaused)this.pause(false);}; this._focusOut=e=>{if(!this.el.contains(e.relatedTarget)&&this.autoplay&&!this.userPaused&&!document.hidden)this.resume(false);}; this._pp=()=>this.toggle(); this._fs=()=>this.toggleFS();
  this.mediaQuery=window.matchMedia?.('(prefers-reduced-motion: reduce)');
  this._motionChange=e=>{this.reducedMotion=!!e.matches;const active=this.slides[this.idx];const activeVideo=active?.querySelector('video');const activeFrame=active?.querySelector('iframe[data-src]');if(this.reducedMotion){this.disableParallax();this.autoplay=false;this.transition=0;this.el.style.setProperty('--fpi-trans','0ms');if(activeVideo)try{activeVideo.pause();}catch(_error){}if(activeFrame)activeFrame.removeAttribute('src');this.media(this.idx);this.pause(false);}else{this.initParallax();this.transition=Math.max(100,parseInt(this.el.dataset.transition,10)||800);this.el.style.setProperty('--fpi-trans',this.transition+'ms');if(activeFrame)activeFrame.removeAttribute('src');this.media(this.idx);this.autoplay=this.configuredAutoplay&&!this.userPaused;if(this.autoplay&&this.visible&&!document.hidden)this.resume(false);}};
  if(this.mediaQuery){if(typeof this.mediaQuery.addEventListener==='function')this.mediaQuery.addEventListener('change',this._motionChange);else if(typeof this.mediaQuery.addListener==='function')this.mediaQuery.addListener(this._motionChange);}
  this._fsChange=()=>{const active=!!(document.fullscreenElement||document.webkitFullscreenElement);this.el.classList.toggle('is-fullscreen',active&&((document.fullscreenElement===this.el)||(document.webkitFullscreenElement===this.el)));};
  document.addEventListener('fullscreenchange',this._fsChange);document.addEventListener('webkitfullscreenchange',this._fsChange);
  this._fsChange();
  this.prevBtn?.addEventListener('click',this._prev); this.nextBtn?.addEventListener('click',this._next); this.playBtn?.addEventListener('click',this._pp); this.fsBtn?.addEventListener('click',this._fs);
  this._dh=[]; this.dots.forEach((d,i)=>{const h=()=>this.goTo(i); d.addEventListener('click',h); this._dh.push([d,h]);});
  this.el.addEventListener('keydown',this._key); this.el.addEventListener('focusin',this._focusIn); this.el.addEventListener('focusout',this._focusOut); if(this.fsBtn&&!this.el.requestFullscreen&&!this.el.webkitRequestFullscreen)this.fsBtn.hidden=true; if(this.drag)this.initPointer(); if(this.hoverPause){this.el.addEventListener('mouseenter',this._enter);this.el.addEventListener('mouseleave',this._leave);}
  this.el.setAttribute('tabindex','0'); this.el.setAttribute('aria-keyshortcuts','ArrowLeft ArrowRight Home End Space'); this.el.setAttribute('data-active-index',String(this.idx));
  if(this.mousewheel){this._whl=e=>{if(e.target.closest('a,button,input,textarea,select'))return; const now=Date.now(); if(now-this.lastWheel<650||Math.abs(e.deltaY)<35)return; this.lastWheel=now; e.preventDefault(); e.deltaY>0?this.next():this.prev();};this.el.addEventListener('wheel',this._whl,{passive:false});}
  this.initParallax(); this.initLazy(); this.initMediaGuards(); this._loadHandlers=[]; this.slides.forEach(s=>s.querySelectorAll('img,video').forEach(m=>{const h=()=>{if(!this.dead)this.autoHeight();};m.addEventListener('load',h,{passive:true});this._loadHandlers.push([m,h]);if(m.tagName==='VIDEO'){m.addEventListener('loadedmetadata',h,{passive:true});this._loadHandlers.push([m,'loadedmetadata',h]);}})); this.initSplitText(); this.initVisibility(); this._resize=()=>{if(this.dead)return;cancelAnimationFrame(this.layoutRaf);this.layoutRaf=requestAnimationFrame(()=>{if(this.dead)return;this.layout();this.setSlideState();this.autoHeight();this.updateUI();});}; if(window.ResizeObserver){this.resizeObserver=new ResizeObserver(()=>{if(!this.dead)this._resize();});this.resizeObserver.observe(this.el);}else{window.addEventListener('resize',this._resize,{passive:true});} document.addEventListener('visibilitychange',this._vis);
  this.layout(); this.idx=Math.min(this.idx,this.maxStart); this.setSlideState(); this.applyTransform(); this.media(this.idx); this.autoHeight(); this.deferPreloadNext(); this.updateUI(); if(this.autoplay)this.schedule(); this.fire('init');
 }
 autoHeight(){if(this.dead||this.el.dataset.heightMode!=='auto')return;const box=this.el.querySelector('.fpi-slider-pro__container');const slide=this.slides[this.idx];if(!box||!slide)return;const width=box.clientWidth;if(!width)return;box.style.height='';this.track.style.height='';let target=box.getBoundingClientRect().height||500;const media=slide.querySelector('.fpi-slider-pro__image,.fpi-slider-pro__video');if(media){let mw=0,mh=0;if(media.tagName==='IMG'){mw=media.naturalWidth;mh=media.naturalHeight;}else{mw=media.videoWidth;mh=media.videoHeight;}if(mw>0&&mh>0)target=Math.max(target,width*(mh/mw));}const content=slide.querySelector('.fpi-slider-pro__content');const overlay=slide.querySelector('.fpi-slider-pro__overlay');if(content&&overlay){const cs=getComputedStyle(overlay);const pad=(parseFloat(cs.paddingTop)||0)+(parseFloat(cs.paddingBottom)||0);target=Math.max(target,content.getBoundingClientRect().height+pad);}box.style.height=Math.ceil(target)+'px';this.track.style.height=Math.ceil(target)+'px';} 
 currentConfig(){const w=window.innerWidth; if(w<=576)return{per:this.perMobile,space:this.spaceMobile}; if(w<=992)return{per:this.perTablet,space:this.spaceTablet}; return{per:this.per,space:this.space};}
 layout(){if(this.dead||!this.track)return; const c=this.currentConfig(), gap=c.space, per=c.per;
  this.el.style.setProperty('--fpi-active-per',c.per); this.el.style.setProperty('--fpi-active-space',gap+'px'); this.track.style.transitionDuration=this.transition+'ms';
  if(this.mode==='coverflow'){this.layoutCoverflow(c);return;}
  if(this.mode==='stack'){this.layoutStack(c);return;}
  if(this.mode==='showcase'){this.layoutShowcase(c);return;}
    if(this.mode==='carousel'){const box=this.el.querySelector('.fpi-slider-pro__container'); const cw=box?box.clientWidth:0; const safePer=Math.min(per,Math.max(1,this.count)); const width=Math.max(1,(cw-gap*(safePer-1))/safePer); this.slides.forEach(s=>{s.style.width=width+'px';s.style.height='100%';}); this.track.style.width=(this.count*width+Math.max(0,this.count-1)*gap)+'px'; this.track.style.gap=gap+'px'; this.maxStart=Math.max(0,Math.ceil(this.count-safePer)); this.idx=Math.min(this.idx,this.maxStart); this.applyTransform(); return;}
  if(this.mode==='vertical'){this.maxStart=Math.max(0,this.count-1); this.track.style.width='100%';this.track.style.height='100%';this.track.style.gap='0';this.slides.forEach(s=>{s.style.flex='0 0 100%';s.style.width='100%';s.style.height='100%';});this.idx=Math.min(this.idx,this.maxStart);this.applyTransform();return;}
  this.maxStart=Math.max(0,this.count-1); this.idx=Math.min(this.idx,this.maxStart); this.track.style.width='100%';this.track.style.height='100%';this.track.style.gap='0';this.slides.forEach(s=>{s.style.flex='0 0 100%';s.style.width='100%';s.style.height='100%';});this.applyTransform();
 }
 layoutCoverflow(c){const box=this.el.querySelector('.fpi-slider-pro__container');const w=box?box.clientWidth:0;const per=Math.max(1,c.per);const gap=Math.max(0,c.space);const slot=(w-gap*Math.max(0,per-1))/per;const item=Math.max(240,Math.min(w*.68,slot));this.maxStart=Math.max(0,this.count-1);this.idx=Math.min(this.idx,this.maxStart);this.track.style.width='100%';this.track.style.height='100%';this.track.style.gap='0';this.slides.forEach(s=>{s.style.width=item+'px';s.style.height='calc(100% - 32px)';s.style.top='16px';s.style.left='50%';s.style.position='absolute';});this.el.style.setProperty('--fpi-layout-gap',gap+'px');this.applyTransform();}
 layoutStack(c){const box=this.el.querySelector('.fpi-slider-pro__container');const w=box?box.clientWidth:0;const per=Math.max(1,c.per);const gap=Math.max(0,c.space);const slot=(w-gap*Math.max(0,per-1))/per;const item=Math.max(260,Math.min(w*.74,slot));this.maxStart=Math.max(0,this.count-1);this.idx=Math.min(this.idx,this.maxStart);this.track.style.width='100%';this.track.style.height='100%';this.track.style.gap='0';this.slides.forEach(s=>{s.style.width=item+'px';s.style.height='calc(100% - 28px)';s.style.top='14px';s.style.left='50%';s.style.position='absolute';});this.el.style.setProperty('--fpi-layout-gap',gap+'px');this.applyStackTransform();}
 layoutShowcase(c){const box=this.el.querySelector('.fpi-slider-pro__container'),w=box?box.clientWidth:0;const per=Math.max(1,c.per);const gap=Math.max(0,c.space);const slot=(w-gap*Math.max(0,per-1))/per;const item=Math.max(280,Math.min(w*.78,slot));this.maxStart=Math.max(0,this.count-1);this.idx=Math.min(this.idx,this.maxStart);this.track.style.width='100%';this.track.style.height='100%';this.track.style.gap='0';this.slides.forEach(s=>{s.style.width=item+'px';s.style.height='calc(100% - 40px)';s.style.top='20px';s.style.left='50%';s.style.position='absolute';});this.el.style.setProperty('--fpi-layout-gap',gap+'px');this.applyShowcaseTransform();}

 applyStackTransform(){const box=this.el.querySelector('.fpi-slider-pro__container'),w=box?box.clientWidth:0,item=this.slides[0]?.getBoundingClientRect().width||Math.max(260,w*.74),dir=this.rtl?-1:1;this.slides.forEach((s,i)=>{let d=i-this.idx;if(this.loop&&this.count>2){if(d>this.count/2)d-=this.count;if(d<-this.count/2)d+=this.count;}const ad=Math.abs(d);const visible=ad<=3;const scale=d===0?1:d===1||d===-1?.92:d===2||d===-2?.84:.76;const stackGap=Math.max(0,this.currentConfig().space);const x=d*(item*.34+stackGap*.35)*dir;const y=ad===0?0:ad===1?10:ad===2?20:28;const rotate=d===0?0:(d<0?-2.5:2.5)*dir;s.style.transform=`translate3d(calc(-50% + ${x}px),${y}px,${d===0?50-ad*8:-ad*24}px) rotate(${rotate}deg) scale(${scale})`;s.style.opacity=visible?(ad===0?1:ad===1?.78:ad===2?.48:.18):0;s.style.filter=ad===0?'none':`brightness(${ad===1?.82:ad===2?.68:.55}) saturate(${ad===1?.9:.72})`;s.style.zIndex=String(100-ad);s.style.visibility=visible?'visible':'hidden';s.setAttribute('aria-hidden',d===0?'false':'true');s.classList.toggle('fpi-slider-pro__slide--stack-near',ad===1);});}
 applyDepthTransform(pos){const c=this.currentConfig(),box=this.el.querySelector('.fpi-slider-pro__container'),w=box?box.clientWidth:0,item=this.slides[0]?.getBoundingClientRect().width||Math.max(240,w*.68),step=Math.max(item*.62,c.space+item*.45),dir=this.rtl?-1:1;this.slides.forEach((s,i)=>{let d=i-pos;if(this.loop&&this.count>2){if(d>this.count/2)d-=this.count;if(d<-this.count/2)d+=this.count;}const ad=Math.abs(d),scale=ad<.001?1:ad<1?.82:ad<2?.70:.58,rotate=d===0?0:(d<0?18:-18)*dir,x=d*step*dir;s.style.transform=`translate3d(calc(-50% + ${x}px),0,${d===0?35:-110+Math.max(0,1-ad)*35}px) rotateY(${rotate}deg) scale(${scale})`;s.style.opacity=ad<.5?1:ad<1.5?.78:ad<2.5?.3:0;s.style.filter=ad<1.5?'none':'brightness(.68) saturate(.78)';s.style.zIndex=String(100-Math.round(ad*10));s.style.visibility=ad<2.8?'visible':'hidden';});}
 applyStackTransformAt(pos){const box=this.el.querySelector('.fpi-slider-pro__container'),w=box?box.clientWidth:0,item=this.slides[0]?.getBoundingClientRect().width||Math.max(260,w*.74),dir=this.rtl?-1:1;this.slides.forEach((s,i)=>{let d=i-pos;if(this.loop&&this.count>2){if(d>this.count/2)d-=this.count;if(d<-this.count/2)d+=this.count;}const ad=Math.abs(d),scale=ad<.5?1:ad<1.5?.92:ad<2.5?.84:.76,x=d*(item*.34)*dir,y=ad<.5?0:ad<1.5?10:ad<2.5?20:28;s.style.transform=`translate3d(calc(-50% + ${x}px),${y}px,${ad<.5?50:-ad*24}px) rotate(${d===0?0:(d<0?-2.5:2.5)*dir}deg) scale(${scale})`;s.style.opacity=ad<.5?1:ad<1.5?.78:ad<2.5?.48:.18;s.style.zIndex=String(100-Math.round(ad*10));s.style.visibility=ad<=3?'visible':'hidden';});}
 applyTransform(){if(this.mode==='coverflow'){this.applyDepthTransform(this.idx);return;}
  if(this.mode==='stack'){this.applyStackTransform();return;}
  if(this.mode==='showcase'){this.applyShowcaseTransform();return;}
  if(this.mode==='vertical'){this.track.style.transform=`translate3d(0,${-this.idx*100}%,0)`;return;}
  if(this.mode==='carousel'){const s=this.slides[0]; if(!s)return; const step=s.getBoundingClientRect().width+this.currentConfig().space; let offset=this.idx*step; if(this.rtl)offset=-offset; this.track.style.transform=`translate3d(${-offset}px,0,0)`;return;}
  if(['fade','zoom','flip','clip','curtain'].includes(this.el.dataset.animation||'')){this.track.style.transform='none';return;}
  let p=this.idx*100; if(this.rtl)p=-p; this.track.style.transform=`translate3d(${-p}%,0,0)`;
 }
 setSlideState(){
  const visibleCount=this.mode==='carousel'?Math.max(1,Math.ceil(this.currentConfig().per)):1;
  this.slides.forEach((slide,index)=>{
   const active=index===this.idx;
   const accessible=this.mode==='carousel' && index>=this.idx && index<this.idx+visibleCount ? true : active;
   slide.classList.toggle('fpi-slider-pro__slide--active',active);
   slide.setAttribute('aria-hidden',accessible?'false':'true');
   slide.setAttribute('aria-live','off');
   if(accessible) slide.removeAttribute('inert'); else slide.setAttribute('inert','');
  });
 }
 show(i,source){if(this.dead||i<0||i>this.maxStart)return; if(i===this.idx){this.media(i);this.updateUI();if(this.autoplay&&!this.paused)this.schedule();return;} const from=this.idx; this.fire('before-change',{current:from,next:i,source:source||'api'});this.idx=i; this.el.setAttribute('data-active-index',String(this.idx));
  this.slides.forEach((s,j)=>{s.classList.toggle('fpi-slider-pro__slide--prev',j===from);});
  this.setSlideState();
  this.layout();this.media(i);this.autoHeight();this.deferPreloadNext();this.updateUI();this.fire('after-change',{index:i});if(this.autoplay&&!this.paused)this.schedule();
 }
 next(auto){if(this.mode==='coverflow' && this.loop){this.maxStart=Math.max(0,this.count-1);} const end=this.maxStart; if(this.count<=1){this.clearTimer();return;} if(end<=0){if(auto)this.clearTimer();return;} if(auto&&this.random&&end>0){let target=this.idx;for(let n=0;n<8&&target===this.idx;n++)target=Math.floor(Math.random()*(end+1));if(target!==this.idx){this.show(target,'autoplay');return;}} if(this.idx>=end){if(this.loop){this.show(0,auto?'autoplay':'next');}else if(auto){this.pause(false);} return;} this.show(this.idx+1,auto?'autoplay':'next');}
 prev(){const end=this.maxStart; if(this.count<=1)return; if(end<=0)return; if(this.idx<=0){if(this.loop)this.show(end,'prev');return;} this.show(this.idx-1,'prev');}
 goTo(i){const target=Math.max(0,Math.min(this.maxStart,i|0));this.show(target,'pagination');}
 delay(){const d=parseInt(this.slides[this.idx]?.dataset.delay||'0',10);return d>0?d:this.speed;}
 schedule(){this.clearTimer();if(!this.autoplay||this.paused)return;const d=this.delay();this.startProgress(d);this.timer=setTimeout(()=>this.next(true),d);}
 clearTimer(){if(this.timer){clearTimeout(this.timer);this.timer=null;}this.resetProgress();}
 startProgress(d){if(!this.progressBar)return;cancelAnimationFrame(this.progressRaf);this.progressBar.style.transition='none';this.progressBar.style.width='0%';this.progressRaf=requestAnimationFrame(()=>{this.progressRaf=0;if(this.dead||!this.progressBar)return;this.progressBar.style.transition=`width ${d}ms linear`;this.progressBar.style.width='100%';});}
 resetProgress(){cancelAnimationFrame(this.progressRaf);this.progressRaf=0;if(this.progressBar){this.progressBar.style.transition='none';this.progressBar.style.width='0%';}}
 pause(user){if(user)this.userPaused=true;this.paused=true;this.clearTimer();this.updateUI();this.fire('pause');}
 resume(user){if(user)this.userPaused=false;else if(this.userPaused)return;this.paused=false;this.updateUI();if(this.autoplay)this.schedule();this.fire('play');}
 toggle(){if(this.paused){if(!this.reducedMotion)this.autoplay=true;this.resume(true);}else{this.pause(true);}}
 updateUI(){if(this.fraction)this.fraction.textContent=`${this.idx+1} / ${this.count}`;this.dots.forEach((d,i)=>{const available=i<=this.maxStart;d.hidden=!available;d.disabled=!available;const a=i===this.idx;d.classList.toggle('fpi-slider-pro__dot--active',a);d.classList.toggle('fpi-slider-pro__thumb--active',a&&d.classList.contains('fpi-slider-pro__thumb'));d.setAttribute('aria-current',a?'true':'false');});const bounded=!this.loop;const atStart=this.idx<=0,atEnd=this.idx>=this.maxStart;if(this.prevBtn){const dis=bounded&&atStart;this.prevBtn.disabled=dis;this.prevBtn.setAttribute('aria-disabled',dis?'true':'false');this.prevBtn.dataset.state=dis?'start':'ready';}if(this.nextBtn){const dis=bounded&&atEnd;this.nextBtn.disabled=dis;this.nextBtn.setAttribute('aria-disabled',dis?'true':'false');this.nextBtn.dataset.state=dis?'end':'ready';}const activeThumb=this.el.querySelector('.fpi-slider-pro__thumb--active');if(activeThumb)activeThumb.scrollIntoView?.({block:'nearest',inline:'nearest',behavior:this.reducedMotion?'auto':'smooth'});if(this.playBtn){const p=this.autoplay&&!this.paused;this.playBtn.setAttribute('aria-pressed',p?'true':'false');this.playBtn.textContent=p?'❚❚':'▶';}}
 onKey(e){const target=e.target;const tag=(target.tagName||'').toLowerCase();if(['input','textarea','select'].includes(tag)||target.isContentEditable)return;if(target!==this.el && target.closest('a,button,[role=button]'))return;let forward=e.key==='ArrowRight',back=e.key==='ArrowLeft';if(this.mode==='vertical'){forward=e.key==='ArrowDown';back=e.key==='ArrowUp';}if(this.rtl&&!['vertical'].includes(this.mode))[forward,back]=[back,forward];if(forward){this.next();e.preventDefault();}else if(back){this.prev();e.preventDefault();}else if(e.key==='Home'){this.goTo(0);e.preventDefault();}else if(e.key==='End'){this.goTo(this.maxStart);e.preventDefault();}else if(e.key===' '){this.toggle();e.preventDefault();}else if(e.key==='Escape'&&document.fullscreenElement){document.exitFullscreen?.();}}
 initPointer(){
  if(!this.nativePointer){this.initTouchFallback();return;}
  this._pd=e=>{
   if(this.pointer.active||e.isPrimary===false)return;
   if(e.pointerType==='mouse'&&e.button!==0)return;
   if(e.target.closest('a,button,input,textarea,select,iframe,video,.fpi-slider-pro__control'))return;
   const axis=this.mode==='vertical'?'y':'x';
   const pos=axis==='y'?e.clientY:e.clientX;
   this.pointer={active:true,start:pos,last:pos,startSecondary:axis==='y'?e.clientX:e.clientY,axis:null,moved:false,pointerId:e.pointerId,touchId:null,startedAt:performance.now()};
   this.el.classList.add('is-pointer-down');
   try{this.el.setPointerCapture(e.pointerId)}catch(_){}
  };
  this._pm=e=>{
   if(!this.pointer.active||e.pointerId!==this.pointer.pointerId)return;
   const primary=this.mode==='vertical'?e.clientY:e.clientX;
   const secondary=this.mode==='vertical'?e.clientX:e.clientY;
   const startPrimary=this.pointer.start;
   const delta=primary-startPrimary;
   const secondaryDelta=secondary-this.pointer.startSecondary;
   if(!this.pointer.axis){
    if(Math.hypot(delta,secondaryDelta)<8)return;
    const horizontalMode=this.mode!=='vertical';
    const primaryAbs=Math.abs(delta),secondaryAbs=Math.abs(secondaryDelta);
    if(horizontalMode){if(secondaryAbs>primaryAbs*1.15){this.cancelPointer(e);return;}}
    else if(primaryAbs<secondaryAbs*1.15){this.cancelPointer(e);return;}
    this.pointer.axis=this.mode==='vertical'?'y':'x';
   }
   this.pointer.last=primary;
   this.pointer.moved=true;
   const box=this.el.getBoundingClientRect();
   const axisSize=this.mode==='vertical'?box.height:box.width;
   const sensitivity=Math.max(180,axisSize*.55);
   const frac=Math.max(-.48,Math.min(.48,-delta/sensitivity));
   if(this.mode==='coverflow')this.applyDepthTransform(this.idx+frac);
   else if(this.mode==='showcase')this.applyShowcaseTransform(this.idx+frac);
   else if(this.mode==='stack')this.applyStackTransformAt(this.idx+frac);
   else if(this.mode==='carousel' || this.mode==='slider'){
    const stackedAnimation=this.mode==='slider'&&['fade','zoom','flip','clip','curtain'].includes(this.el.dataset.animation||'');
    if(!stackedAnimation){
     const distance=delta*(this.rtl && this.mode!=='vertical'?-1:1);
     const width=Math.max(1,box.width);
     const preview=Math.max(-.85,Math.min(.85,-distance/width));
     this.track.style.transitionDuration='0ms';
     this.track.style.transform=`translate3d(calc(var(--fpi-drag-base, 0px) + ${(-preview*width).toFixed(2)}px),0,0)`;
    }
   }
   if(this.pointer.axis){e.preventDefault();}
  };
  this._pu=e=>{
   if(!this.pointer.active||e.pointerId!==this.pointer.pointerId)return;
   const d=this.pointer.last-this.pointer.start;
   const moved=this.pointer.moved;
   const axis=this.pointer.axis;
   const elapsed=Math.max(1,performance.now()-(this.pointer.startedAt||performance.now()));
   const velocity=Math.abs(d)/elapsed;
   const id=this.pointer.pointerId;
   this.pointer={active:false,start:0,last:0,startSecondary:0,axis:null,moved:false,pointerId:null,touchId:null};
   this.el.classList.remove('is-pointer-down','is-dragging');
   if(id!==null)try{this.el.releasePointerCapture(id)}catch(_){}
   if(!axis||!moved)return;
   this.track.style.transitionDuration=this.transition+'ms';
   const axisLength=this.mode==='vertical'?this.el.clientHeight:this.el.clientWidth;
   const threshold=velocity>.65?18:Math.max(28,Math.min(52,axisLength*.045));
   if(Math.abs(d)<=threshold){this.applyTransform();return;}
   const dir=d<0?1:-1;
   if(this.mode==='vertical')dir>0?this.next():this.prev();
   else (this.rtl?dir*-1:dir)>0?this.next():this.prev();
  };
  this.cancelPointer=e=>{
   const id=this.pointer.pointerId;
   this.pointer={active:false,start:0,last:0,startSecondary:0,axis:null,moved:false,pointerId:null,touchId:null};
   this.el.classList.remove('is-pointer-down','is-dragging');
   if(id!==null)try{this.el.releasePointerCapture(id)}catch(_){}
   this.applyTransform();
  };
  this._pc=e=>{if(this.pointer.active&&e.pointerId===this.pointer.pointerId)this.cancelPointer(e);};
  this._lc=e=>{if(this.pointer.active&&e.pointerId===this.pointer.pointerId)this.cancelPointer(e);};
  this.el.addEventListener('pointerdown',this._pd);this.el.addEventListener('pointermove',this._pm);this.el.addEventListener('pointerup',this._pu);this.el.addEventListener('pointercancel',this._pc);this.el.addEventListener('lostpointercapture',this._lc);
 }


 initTouchFallback(){
  this._td=e=>{
   if(this.pointer.active)return;
   const t=e.changedTouches?.[0];if(!t)return;
   if(e.target.closest('a,button,input,textarea,select,iframe,video,.fpi-slider-pro__control'))return;
   const axis=this.mode==='vertical'?'y':'x';const pos=axis==='y'?t.clientY:t.clientX;
   this.pointer={active:true,start:pos,last:pos,startSecondary:axis==='y'?t.clientX:t.clientY,axis:null,moved:false,pointerId:null,touchId:t.identifier,startedAt:Date.now()};
   this.el.classList.add('is-pointer-down');
  };
  this._tm=e=>{
   if(!this.pointer.active)return;
   const t=Array.from(e.changedTouches||[]).find(touch=>touch.identifier===this.pointer.touchId);if(!t)return;
   const primary=this.mode==='vertical'?t.clientY:t.clientX;
   const secondary=this.mode==='vertical'?t.clientX:t.clientY;
   const delta=primary-this.pointer.start,secondaryDelta=secondary-this.pointer.startSecondary;
   if(!this.pointer.axis){
    if(Math.hypot(delta,secondaryDelta)<8)return;
    const primaryAbs=Math.abs(delta),secondaryAbs=Math.abs(secondaryDelta);
    if((this.mode!=='vertical'&&secondaryAbs>primaryAbs*1.15)||(this.mode==='vertical'&&primaryAbs<secondaryAbs*1.15)){this.cancelTouch();return;}
    this.pointer.axis=this.mode==='vertical'?'y':'x';
   }
   this.pointer.last=primary;this.pointer.moved=true;e.preventDefault();
  };
  this._tu=e=>{
   if(!this.pointer.active)return;
   const ended=Array.from(e.changedTouches||[]).some(touch=>touch.identifier===this.pointer.touchId);if(!ended)return;
   const d=this.pointer.last-this.pointer.start,axis=this.pointer.axis,moved=this.pointer.moved;
   this.pointer={active:false,start:0,last:0,startSecondary:0,axis:null,moved:false,pointerId:null,touchId:null,startedAt:0};
   this.el.classList.remove('is-pointer-down','is-dragging');
   if(!axis||!moved)return;
   const axisLength=this.mode==='vertical'?this.el.clientHeight:this.el.clientWidth;
   const threshold=Math.max(28,Math.min(52,axisLength*.045));
   if(Math.abs(d)<=threshold){this.applyTransform();return;}
   const dir=d<0?1:-1;
   if(this.mode==='vertical')dir>0?this.next():this.prev();
   else(this.rtl?dir*-1:dir)>0?this.next():this.prev();
  };
  this.cancelTouch=e=>{
   if(e&&this.pointer.active&&e.changedTouches&&!Array.from(e.changedTouches).some(touch=>touch.identifier===this.pointer.touchId))return;
   this.pointer={active:false,start:0,last:0,startSecondary:0,axis:null,moved:false,pointerId:null,touchId:null,startedAt:0};
   this.el.classList.remove('is-pointer-down','is-dragging');this.applyTransform();
  };
  this._tc=e=>this.cancelTouch(e);
  this.el.addEventListener('touchstart',this._td,{passive:true});
  this.el.addEventListener('touchmove',this._tm,{passive:false});
  this.el.addEventListener('touchend',this._tu,{passive:true});
  this.el.addEventListener('touchcancel',this._tc,{passive:true});
 }

 initMediaGuards(){
  this._mediaHandlers=[];
  this.slides.forEach((slide,index)=>{
   slide.querySelectorAll('img,video,iframe').forEach(media=>{
    const handler=()=>{
     if(this.dead)return;
     media.classList.add('fpi-media-error');
     media.setAttribute('aria-hidden','true');
     if(media.tagName==='VIDEO'||media.tagName==='IFRAME'){slide.querySelectorAll('[data-video-error-fallback]').forEach(fallback=>fallback.hidden=false);}
     if(media.tagName==='IMG'){
      media.removeAttribute('srcset');
      media.removeAttribute('sizes');
     }
     slide.classList.add('fpi-slider-pro__slide--media-error');
     slide.dataset.mediaError='1';
     if(index===this.idx)this.autoHeight();
     this.fire('media-error',{index:index,type:media.tagName.toLowerCase()});
    };
    media.addEventListener('error',handler,{passive:true});
    this._mediaHandlers.push([media,handler]);
   });
  });
 }

 initSplitText(){if(!this.split)return; this.slides.forEach(slide=>{slide.querySelectorAll('.fpi-slider-pro__title,.fpi-slider-pro__description').forEach(node=>{if(node.dataset.fpiSplitReady==='1')return; const walker=document.createTreeWalker(node,NodeFilter.SHOW_TEXT); const textNodes=[]; while(walker.nextNode())textNodes.push(walker.currentNode); textNodes.forEach(t=>{const frag=document.createDocumentFragment(); const parts=t.nodeValue.split(/(\s+)/); let wi=0; parts.forEach(part=>{if(!part)return; if(/^\s+$/.test(part)){frag.appendChild(document.createTextNode(part));return;} const span=document.createElement('span'); span.className='fpi-split-word'; span.style.setProperty('--fpi-word-index',String(wi++)); span.textContent=part; frag.appendChild(span);}); t.parentNode.replaceChild(frag,t);}); node.dataset.fpiSplitReady='1';});});}

 initParallax(){if(!this.parallax||this.reducedMotion||this._mm)return;this.parallaxNodes=[...this.el.querySelectorAll('.fpi-slider-pro__layers,.fpi-slider-pro__content')];this._mm=e=>{if(this.raf)return;this.raf=requestAnimationFrame(()=>{this.raf=0;const r=this.el.getBoundingClientRect();if(!r.width||!r.height)return;const x=((e.clientX-r.left)/r.width-.5)*2,y=((e.clientY-r.top)/r.height-.5)*2;this.parallaxNodes.forEach((n,i)=>n.style.transform=`translate3d(${(x*-8*(i?1:.6)).toFixed(1)}px,${(y*-6*(i?1:.6)).toFixed(1)}px,0)`);});};this._ml=()=>this.parallaxNodes.forEach(n=>n.style.transform='');this.el.addEventListener('mousemove',this._mm);this.el.addEventListener('mouseleave',this._ml);}
 disableParallax(){if(this._mm)this.el.removeEventListener('mousemove',this._mm);if(this._ml)this.el.removeEventListener('mouseleave',this._ml);(this.parallaxNodes||[]).forEach(node=>node.style.transform='');this._mm=null;this._ml=null;}
 initLazy(){if(!('IntersectionObserver'in window))return;this.lazyObserver=new IntersectionObserver(es=>es.forEach(en=>{if(!en.isIntersecting)return;const s=en.target;s.querySelectorAll('img[data-src]').forEach(n=>{n.src=n.dataset.src;n.removeAttribute('data-src');});this.lazyObserver.unobserve(s);}),{rootMargin:'120px 160px'});this.slides.forEach((s,i)=>{if(i!==this.idx)this.lazyObserver.observe(s);});}
 deferPreloadNext(){if(this.preloadTimer){if('cancelIdleCallback'in window)window.cancelIdleCallback(this.preloadTimer);clearTimeout(this.preloadTimer);this.preloadTimer=0;}if(!this.count||this.dead)return;const run=()=>{this.preloadTimer=0;this.preloadNext();};if('requestIdleCallback'in window)this.preloadTimer=window.requestIdleCallback(run,{timeout:900});else this.preloadTimer=window.setTimeout(run,180);}
 preloadNext(){if(!this.loop&&this.idx>=this.count-1)return;const i=(this.idx+1)%this.count;if(this.preloaded.has(i))return;const slide=this.slides[i];const img=slide?.querySelector('.fpi-slider-pro__image,img[data-src]');const src=img?.dataset.src||img?.currentSrc||img?.src;if(src){const p=new Image();p.fetchPriority='low';p.decoding='async';p.src=src;this.preloaded.add(i);}}
 initVisibility(){if(!('IntersectionObserver'in window))return;this.visibilityObserver=new IntersectionObserver(es=>{const entry=es[0];if(!entry)return;const wasVisible=this.visible;this.visible=entry.isIntersecting;if(this.visible&&!wasVisible){if(this.autoplay&&!this.userPaused)this.resume(false);}else if(!this.visible&&wasVisible&&this.autoplay){this.pause(false);}}, {threshold:0.01,rootMargin:'120px'});this.visibilityObserver.observe(this.el);}
 media(i){
  if(this.dead||!this.slides[i])return;
  this.slides.forEach((slide,index)=>{
   const video=slide.querySelector('video');
   if(video){
    if(index===i){
     const source=video.querySelector('source[data-src]');
     if(source&&source.dataset.src){source.src=source.dataset.src;source.removeAttribute('data-src');video.load();}
     if(!this.reducedMotion&&this.videoAutoplay){const promise=video.play();if(promise&&typeof promise.catch==='function')promise.catch(()=>{});}
    }else{try{video.pause();}catch(_error){}}
   }
   const frame=slide.querySelector('iframe[data-src]');
   if(!frame)return;
   if(index===i){
    if(!frame.getAttribute('src')){
     let src=frame.dataset.src;
     if(!src)return;
     if(this.reducedMotion){
      try{const url=new URL(src,window.location.href);url.searchParams.set('autoplay','0');src=url.toString();}
      catch(_error){src=src.replace(/([?&])autoplay=1(?:&|$)/,'$1autoplay=0');}
     }
     try{frame.setAttribute('src',src);}catch(_error){frame.classList.add('fpi-media-error');}
    }
   }else if(frame.getAttribute('src')){
    frame.removeAttribute('src');
   }
  });
 }

 toggleFS(){const active=document.fullscreenElement||document.webkitFullscreenElement;if(active){(document.exitFullscreen||document.webkitExitFullscreen)?.call(document);return;}const fn=this.el.requestFullscreen||this.el.webkitRequestFullscreen;if(fn)Promise.resolve(fn.call(this.el)).catch(()=>{});}
 fire(name,detail){this.el.dispatchEvent(new CustomEvent('fpi-slider:'+name,{bubbles:true,detail:detail||{index:this.idx}}));}
 destroy(){
  if(this.dead)return;
  this.dead=true;
  this.clearTimer();
  if(this.prevBtn&&this._prev)this.prevBtn.removeEventListener('click',this._prev);
  if(this.nextBtn&&this._next)this.nextBtn.removeEventListener('click',this._next);
  if(this.playBtn&&this._pp)this.playBtn.removeEventListener('click',this._pp);
  if(this.fsBtn&&this._fs)this.fsBtn.removeEventListener('click',this._fs);
  if(this._key)this.el.removeEventListener('keydown',this._key);
  if(this._focusIn)this.el.removeEventListener('focusin',this._focusIn);
  if(this._focusOut)this.el.removeEventListener('focusout',this._focusOut);
  if(this._whl)this.el.removeEventListener('wheel',this._whl);
  if(this._enter)this.el.removeEventListener('mouseenter',this._enter);
  if(this._leave)this.el.removeEventListener('mouseleave',this._leave);
  if(this._pd)this.el.removeEventListener('pointerdown',this._pd);
  if(this._pm)this.el.removeEventListener('pointermove',this._pm);
  if(this._pu)this.el.removeEventListener('pointerup',this._pu);
  if(this._pc)this.el.removeEventListener('pointercancel',this._pc);
  if(this._lc)this.el.removeEventListener('lostpointercapture',this._lc);
  this.disableParallax();
  if(this._vis)document.removeEventListener('visibilitychange',this._vis);
  if(this.mediaQuery){if(typeof this.mediaQuery.removeEventListener==='function')this.mediaQuery.removeEventListener('change',this._motionChange);else if(typeof this.mediaQuery.removeListener==='function')this.mediaQuery.removeListener(this._motionChange);}
  if(this._fsChange){document.removeEventListener('fullscreenchange',this._fsChange);document.removeEventListener('webkitfullscreenchange',this._fsChange);}
  if(this._td)this.el.removeEventListener('touchstart',this._td);if(this._tm)this.el.removeEventListener('touchmove',this._tm);if(this._tu)this.el.removeEventListener('touchend',this._tu);if(this._tc)this.el.removeEventListener('touchcancel',this._tc);
  this._dh?.forEach(([dot,handler])=>dot.removeEventListener('click',handler));
  this._mediaHandlers?.forEach(([media,handler])=>media.removeEventListener('error',handler));
  this._loadHandlers?.forEach(([media,eventOrHandler,handler])=>{if(handler){media.removeEventListener(eventOrHandler,handler);}else{media.removeEventListener('load',eventOrHandler);}});
  this.lazyObserver?.disconnect();
  cancelAnimationFrame(this.layoutRaf);
  cancelAnimationFrame(this.raf);
  cancelAnimationFrame(this.progressRaf);
  if(this.preloadTimer){if('cancelIdleCallback'in window)window.cancelIdleCallback(this.preloadTimer);clearTimeout(this.preloadTimer);this.preloadTimer=0;}
  if(this.visibilityObserver)this.visibilityObserver.disconnect();
  if(this.resizeObserver)this.resizeObserver.disconnect();
  else if(this._resize)window.removeEventListener('resize',this._resize);
  if(this.el.id)window.FpiSliderProInstances?.delete(this.el.id);
  if(this.el.fpiSliderPro===this)this.el.fpiSliderPro=null;
  this.fire('destroy');
 }
}
window.FpiSliderProInstances=window.FpiSliderProInstances instanceof Map?window.FpiSliderProInstances:new Map();
function initSlider(el){if(!el||el.nodeType!==1||!el.matches('.fpi-slider-pro')||el.fpiSliderPro)return;try{el.fpiSliderPro=new FpiSliderPro(el);if(el.fpiSliderPro.count&&el.id)window.FpiSliderProInstances.set(el.id,el.fpiSliderPro);}catch(err){el.classList.add('fpi-slider-pro--runtime-error');if(window.console&&typeof console.error==='function')console.error('FPI Slider Pro runtime initialization failed',err);}}
function boot(root=document){if(root.matches&&root.matches('.fpi-slider-pro'))initSlider(root);root.querySelectorAll?.('.fpi-slider-pro').forEach(initSlider);}
function destroyDetached(root){if(!root||root.nodeType!==1)return;const candidates=[];if(root.matches?.('.fpi-slider-pro'))candidates.push(root);root.querySelectorAll?.('.fpi-slider-pro').forEach(el=>candidates.push(el));candidates.forEach(el=>{if(!el.isConnected&&el.fpiSliderPro){el.fpiSliderPro.destroy();el.fpiSliderPro=null;}});}
function observeDynamicSliders(){if(!('MutationObserver'in window)||!document.documentElement)return;const observer=new MutationObserver(records=>{records.forEach(record=>{record.addedNodes.forEach(node=>{if(node.nodeType===1)boot(node);});record.removedNodes.forEach(destroyDetached);});});observer.observe(document.documentElement,{childList:true,subtree:true});}
function start(){boot();observeDynamicSliders();}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start,{once:true});else start();
})();
