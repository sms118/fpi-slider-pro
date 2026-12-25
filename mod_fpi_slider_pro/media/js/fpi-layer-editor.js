(function(){
 'use strict';
 const selector='[data-fpi-layer-editor]';
 const field=(row,key)=>{if(!row)return null;const radios=row.querySelectorAll('input[type="radio"][name$="['+key+']"]');if(radios.length)return Array.from(radios).find(el=>el.checked)||radios[0];return row.querySelector('input[name$="['+key+']"],select[name$="['+key+']"],textarea[name$="['+key+']"]');};
 const clamp=(value,min,max)=>Math.max(min,Math.min(max,Number.parseFloat(value)||0));
 const closestLayerRow=(node)=>{for(let i=0;node&&i<40;i++,node=node.parentElement){if(field(node,'l_x')&&field(node,'l_y'))return node;}return null;};
 const findSlide=(row)=>{for(let node=row,i=0;node&&i<50;i++,node=node.parentElement){if(field(node,'image')&&field(node,'type'))return node;}return null;};
 const layerRows=(slide)=>{if(!slide)return[];const inputs=slide.querySelectorAll('input[name$="[l_x]"]');const rows=[];inputs.forEach(input=>{const row=closestLayerRow(input);if(row&&!rows.includes(row))rows.push(row);});return rows;};
 const groupIdFor=(row)=>legacyFieldValue(row,'l_group');
 const groupRowsFor=(rows,row)=>{const id=groupIdFor(row);return id?rows.filter(item=>groupIdFor(item)===id):[row];};
 const activeDevice=(row)=>{const slide=row?findSlide(row):null;const root=slide&&slide.querySelector(selector);return root?.querySelector('.fpi-layer-editor__stage')?.dataset.device||'desktop';};
 function rootSchema(){const first=document.querySelector(selector);return first?.dataset.responsiveSchema||'{}';}
 const responsiveSchema=(()=>{try{return JSON.parse(rootSchema());}catch(_e){return {};}})();
 const fallbackResponsiveDefaults={x:5,y:10,z_index:5,weight:'400',line_height:1.4,size:0,color:'#ffffff',width:0,height:0,opacity:100,rotate:0,padding:0,radius:0,background:'',border_width:0,border_color:'',shadow:'none',delay:0,anim:'fade'};
 const responsiveProperties=Object.keys(responsiveSchema).length?Object.keys(responsiveSchema):Object.keys(fallbackResponsiveDefaults);
 const responsiveDefaults=Object.keys(responsiveSchema).length?Object.fromEntries(Object.entries(responsiveSchema).map(([key,definition])=>[key,definition.default])):fallbackResponsiveDefaults;
 const responsiveKey=(key)=>String(key||'').replace(/^l_/,'');
 const isResponsiveKey=(key)=>responsiveProperties.includes(responsiveKey(key));
 const legacyFieldValue=(row,key)=>{const el=field(row,key);return el?String(el.value??'').trim():'';};
 const defaultResponsiveModel=()=>({schema:1,devices:{desktop:{...responsiveDefaults},tablet:{...responsiveDefaults},mobile:{...responsiveDefaults}}});
 const modelForRow=(row)=>{
  const hidden=field(row,'l_responsive');
  let model=null;
  if(hidden&&String(hidden.value||'').trim()){
   try{const parsed=JSON.parse(hidden.value);if(parsed&&parsed.schema===1&&parsed.devices&&typeof parsed.devices==='object')model=parsed;}catch(_e){}
  }
  if(!model){
   model=defaultResponsiveModel();
   responsiveProperties.forEach(key=>{
    const desktop=legacyFieldValue(row,'l_'+key);
    model.devices.desktop[key]=desktop===''?responsiveDefaults[key]:desktop;
    ['tablet','mobile'].forEach(device=>{
     const override=legacyFieldValue(row,'l_'+key+'_'+device);
     model.devices[device][key]=override===''?model.devices.desktop[key]:override;
    });
   });
   if(hidden)hidden.value=JSON.stringify(model);
  }
  ['desktop','tablet','mobile'].forEach(device=>{if(!model.devices[device]||typeof model.devices[device]!=='object')model.devices[device]={};});
  responsiveProperties.forEach(key=>{
   ['desktop','tablet','mobile'].forEach(device=>{
    if(!Object.prototype.hasOwnProperty.call(model.devices[device],key))model.devices[device][key]=responsiveDefaults[key];
   });
  });
  return model;
 };
 const saveModel=(row,model)=>{const hidden=field(row,'l_responsive');if(!hidden)return;hidden.value=JSON.stringify(model);};
 const value=(row,key)=>{
  const baseKey=key.startsWith('l_')?key:'l_'+key;
  if(isResponsiveKey(baseKey))return String(modelForRow(row).devices[activeDevice(row)][responsiveKey(baseKey)]??'');
  const raw=field(row,baseKey);if(!raw)return '';if(baseKey==='l_content'&&window.tinymce){const editor=window.tinymce.get(raw.id);if(editor)return editor.getContent();}return String(raw.value||'').trim();
 };
 const writeValue=(row,key,val)=>{
  const baseKey=key.startsWith('l_')?key:'l_'+key;
  if(isResponsiveKey(baseKey)){const model=modelForRow(row);model.devices[activeDevice(row)][responsiveKey(baseKey)]=val;saveModel(row,model);return;}
  const el=field(row,baseKey);if(el){el.value=val;dispatch(el);}
 };
 const renderInspector=(root,row)=>{
  let panel=root.querySelector('[data-responsive-inspector]');
  if(!panel){panel=document.createElement('div');panel.className='fpi-layer-editor__inspector';panel.dataset.responsiveInspector='';root.insertBefore(panel,root.querySelector('.fpi-layer-editor__stage'));}
  if(!row){panel.hidden=true;return;}
  panel.hidden=false;
  const device=activeDevice(row);
  const isFa=(root.dataset.language||'').toLowerCase().startsWith('fa');
  const fields=isFa?
   [['x','موقعیت افقی (%)','number'],['y','موقعیت عمودی (%)','number'],['z_index','ترتیب لایه (Z-index)','number'],['weight','ضخامت قلم','weight'],['line_height','فاصله خطوط','number'],['size','اندازه قلم (px)','number'],['width','عرض (px)','number'],['height','ارتفاع (px)','number'],['opacity','شفافیت (%)','number'],['rotate','چرخش (درجه)','number'],['padding','فاصله داخلی (px)','number'],['radius','گردی گوشه (px)','number'],['color','رنگ متن','color'],['background','رنگ پس‌زمینه','color'],['border_width','ضخامت کادر (px)','number'],['border_color','رنگ کادر','color'],['shadow','سایه','select'],['delay','تأخیر انیمیشن (ms)','number'],['anim','نوع ورود','animation']]:
   [['x','X (%)','number'],['y','Y (%)','number'],['z_index','Z-index','number'],['weight','Font weight','weight'],['line_height','Line height','number'],['size','Font size (px)','number'],['width','Width (px)','number'],['height','Height (px)','number'],['opacity','Opacity (%)','number'],['rotate','Rotation (deg)','number'],['padding','Padding (px)','number'],['radius','Radius (px)','number'],['color','Text color','color'],['background','Background','color'],['border_width','Border width (px)','number'],['border_color','Border color','color'],['shadow','Shadow','select'],['delay','Animation delay (ms)','number'],['anim','Entrance animation','animation']];
  const attr=(value)=>String(value??'').replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
  const title=isFa?(device==='desktop'?'دسکتاپ':device==='tablet'?'تبلت':'موبایل'):(device==='desktop'?'Desktop':device==='tablet'?'Tablet':'Mobile');
  const model=modelForRow(row);
  const fieldMarkup=fields.map(([key,label,type])=>{
   const val=model.devices[device][key]??responsiveDefaults[key];
   if(type==='color'){
    const colorValue=/^#[0-9a-f]{6}$/i.test(String(val||''))?val:'#ffffff';
    return '<label>'+label+'<input type="color" data-responsive-control="'+key+'" value="'+attr(colorValue)+'"></label>';
   }
   if(type==='select'||type==='animation'||type==='weight'){
    const optionLabels={
     none:isFa?'بدون':'None',soft:isFa?'ملایم':'Soft',strong:isFa?'قوی':'Strong',
     fade:isFa?'محو':'Fade',up:isFa?'ورود از پایین':'Up',down:isFa?'ورود از بالا':'Down',
     start:isFa?'از ابتدا':'From start',end:isFa?'از انتها':'From end',zoom:isFa?'بزرگ‌نمایی':'Zoom'
    };
    const choices=Array.isArray(responsiveSchema[key]?.values)?responsiveSchema[key].values:[];
    const options=choices.map(optionValue=>[optionValue,optionLabels[optionValue]||optionValue]);
    return '<label>'+label+'<select data-responsive-control="'+key+'">'+options.map(([optionValue,text])=>'<option value="'+attr(optionValue)+'" '+(String(val)===optionValue?'selected':'')+'>'+attr(text)+'</option>').join('')+'</select></label>';
   }
   const definition=responsiveSchema[key]||{};
   const step=definition.step??1;
   const min=Number.isFinite(Number(definition.min))?' min="'+attr(definition.min)+'"':'';
   const max=Number.isFinite(Number(definition.max))?' max="'+attr(definition.max)+'"':'';
   return '<label>'+label+'<input type="number" step="'+step+'"'+min+max+' data-responsive-control="'+key+'" value="'+attr(val)+'"></label>';
  }).join('');
  const visibility=['desktop','tablet','mobile'].map(deviceName=>{
   const radios=row.querySelectorAll('input[type=radio][name$="[l_'+deviceName+']"]');
   const chosen=Array.from(radios).find(r=>r.checked);
   const checked=!chosen||chosen.value!=='0';
   const label=isFa?({desktop:'دسکتاپ',tablet:'تبلت',mobile:'موبایل'}[deviceName]):deviceName;
   return '<label><input type="checkbox" data-layer-visible="'+deviceName+'" '+(checked?'checked':'')+'> '+label+'</label>';
  }).join('');
  const rawLayerKind=value(row,'l_type');
  const layerKind=['text','heading','button','image','video','shape'].includes(rawLayerKind)?rawLayerKind:'text';
  const mediaKey=layerKind==='image'?'l_image':(layerKind==='video'?'l_video':'');
  const mediaValue=mediaKey?legacyFieldValue(row,mediaKey):'';
  const mediaMarkup=mediaKey?'<div class="fpi-layer-editor__media-control" data-layer-media-control data-media-kind="'+layerKind+'"><label>'+(isFa?(layerKind==='image'?'تصویر لایه':'ویدئوی لایه'):(layerKind==='image'?'Layer image':'Layer video'))+'<input type="text" data-layer-media value="'+attr(mediaValue)+'" placeholder="images/example.'+(layerKind==='image'?'jpg':'mp4')+'"></label><div class="fpi-layer-editor__media-preview" data-layer-media-preview>'+(mediaValue?(layerKind==='image'?'<img src="'+attr(resolveMediaUrl(root,mediaValue))+'" alt="">':'<video src="'+attr(resolveMediaUrl(root,mediaValue))+'" muted playsinline preload="metadata" controls></video>'):'<span class="fpi-layer-editor__media-empty">'+(isFa?'هنوز رسانه‌ای انتخاب نشده است':'No media selected')+'</span>')+'</div><div class="fpi-layer-editor__media-actions"><button type="button" class="btn btn-sm btn-outline-primary" data-layer-media-pick>'+(isFa?'انتخاب از رسانه':'Select from Media')+'</button><button type="button" class="btn btn-sm btn-outline-danger" data-layer-media-clear '+(mediaValue?'':'disabled')+'>'+(isFa?'حذف رسانه':'Clear media')+'</button></div></div>':'';
  const currentGroupName=legacyFieldValue(row,'l_group_name');
  const groupMarkup='<div class="fpi-layer-editor__persistent-group"><strong>'+(isFa?'گروه‌بندی پایدار لایه‌ها':'Persistent layer groups')+'</strong><label>'+(isFa?'نام گروه':'Group name')+'<input type="text" maxlength="64" data-layer-group-name value="'+attr(currentGroupName)+'" placeholder="'+(isFa?'مثلاً عنوان و دکمه':'e.g. Heading and button')+'"></label><div class="fpi-layer-editor__group-actions"><button type="button" class="btn btn-sm btn-outline-primary" data-layer-group-apply>'+(isFa?'گروه‌بندی لایه‌های انتخاب‌شده':'Group selected layers')+'</button><button type="button" class="btn btn-sm btn-outline-danger" data-layer-group-clear>'+(isFa?'لغو گروه':'Ungroup selected')+'</button></div><small data-layer-group-status></small></div>';
  const alignMarkup='<div class="fpi-layer-editor__alignment"><strong>'+(isFa?'تراز سریع لایه:':'Quick alignment:')+'</strong><div class="fpi-layer-editor__alignment-row">'+[['x-start',isFa?'ابتدای افقی':'Inline start'],['x-center',isFa?'مرکز افقی':'Horizontal center'],['x-end',isFa?'انتهای افقی':'Inline end']].map(([key,label])=>'<button type="button" class="btn btn-sm btn-outline-secondary" data-layer-align="'+key+'">'+label+'</button>').join('')+'</div><div class="fpi-layer-editor__alignment-row">'+[['y-start',isFa?'بالا':'Top'],['y-center',isFa?'وسط عمودی':'Vertical center'],['y-end',isFa?'پایین':'Bottom']].map(([key,label])=>'<button type="button" class="btn btn-sm btn-outline-secondary" data-layer-align="'+key+'">'+label+'</button>').join('')+'</div></div>'+'<div class="fpi-layer-editor__group-tools"><label><input type="checkbox" data-apply-selected> '+(isFa?'اعمال تنظیمات به همه لایه‌های انتخاب‌شده':'Apply settings to all selected layers')+'</label><span data-layer-selection-count></span></div>';
  panel.innerHTML='<div class="fpi-layer-editor__inspector-title">'+title+(isFa?' — تنظیمات لایه':' — Layer style')+'</div>'+groupMarkup+alignMarkup+mediaMarkup+'<div class="fpi-layer-editor__inspector-grid">'+fieldMarkup+'</div><div class="fpi-layer-editor__visibility"><strong>'+(isFa?'نمایش لایه در:':'Show layer on:')+'</strong>'+visibility+'</div>';
  const groupNameInput=panel.querySelector('[data-layer-group-name]');
  const groupStatus=panel.querySelector('[data-layer-group-status]');
  const groupTargets=()=>{const rows=layerRows(findSlide(root));const selected=(root._fpiSelectedRows||[row]).filter(item=>rows.includes(item));return selected.includes(row)?selected:[...selected,row];};
  const groupApply=panel.querySelector('[data-layer-group-apply]');
  if(groupApply)groupApply.addEventListener('click',()=>{
   const name=String(groupNameInput?.value||'').replace(/[\u0000-\u001f\u007f]/g,'').trim().slice(0,64);
   if(!name){if(groupStatus)groupStatus.textContent=isFa?'نام گروه را وارد کنید':'Enter a group name';return;}
   const id='fpi-group-'+Date.now().toString(36)+'-'+Math.random().toString(36).slice(2,8);
   const targets=groupTargets();
   targets.forEach(target=>{const idField=field(target,'l_group'),nameField=field(target,'l_group_name');if(idField){idField.value=id;dispatch(idField);}if(nameField){nameField.value=name;dispatch(nameField);}});
   root._fpiSelectedRows=targets;root._activeLayerRow=row;refresh(root);
  });
  const groupClear=panel.querySelector('[data-layer-group-clear]');
  if(groupClear)groupClear.addEventListener('click',()=>{
   groupTargets().forEach(target=>{const idField=field(target,'l_group'),nameField=field(target,'l_group_name');if(idField){idField.value='';dispatch(idField);}if(nameField){nameField.value='';dispatch(nameField);}});
   root._fpiSelectedRows=[row];refresh(root);
  });
  const mediaControl=panel.querySelector('[data-layer-media]');
  if(mediaControl){
   const mediaField=field(row,mediaKey);
   const preview=panel.querySelector('[data-layer-media-preview]');
   const clearButton=panel.querySelector('[data-layer-media-clear]');
   const renderMediaPreview=(raw)=>{
    if(!preview)return;
    const url=resolveMediaUrl(root,String(raw||'').trim());
    preview.replaceChildren();
    if(!url){const empty=document.createElement('span');empty.className='fpi-layer-editor__media-empty';empty.textContent=isFa?'هنوز رسانه‌ای انتخاب نشده است':'No media selected';preview.appendChild(empty);if(clearButton)clearButton.disabled=true;return;}
    if(clearButton)clearButton.disabled=false;
    if(layerKind==='image'){const img=document.createElement('img');img.src=url;img.alt='';img.loading='lazy';img.addEventListener('error',()=>{img.replaceWith(Object.assign(document.createElement('span'),{className:'fpi-layer-editor__media-empty',textContent:isFa?'بارگذاری تصویر ناموفق بود':'Image preview unavailable'}));},{once:true});preview.appendChild(img);}
    else{const video=document.createElement('video');video.src=url;video.muted=true;video.playsInline=true;video.preload='metadata';video.controls=true;video.addEventListener('error',()=>{video.replaceWith(Object.assign(document.createElement('span'),{className:'fpi-layer-editor__media-empty',textContent:isFa?'پیش‌نمایش ویدئو در دسترس نیست':'Video preview unavailable'}));},{once:true});preview.appendChild(video);}
   };
   const syncMedia=()=>{if(!mediaField)return;mediaField.value=mediaControl.value.trim();dispatch(mediaField);mediaField.dispatchEvent(new Event('change',{bubbles:true}));renderMediaPreview(mediaControl.value);refresh(root,{preserveInspector:true});};
   if(mediaField){
    mediaField.dataset.fpiLayerMediaSync='1';
    mediaControl.addEventListener('change',syncMedia);
    mediaControl.addEventListener('keydown',event=>{if(event.key==='Enter'){event.preventDefault();syncMedia();}});
    if(mediaField.dataset.fpiMediaPreviewBound!=='1'){mediaField.dataset.fpiMediaPreviewBound='1';mediaField.addEventListener('change',()=>{const activePanel=root.querySelector('[data-responsive-inspector]');const activeControl=activePanel&&activePanel.querySelector('[data-layer-media]');if(activeControl){activeControl.value=mediaField.value||'';const preview=activePanel.querySelector('[data-layer-media-preview]');if(preview){preview.replaceChildren();const url=resolveMediaUrl(root,mediaField.value||'');if(url){const kind=activePanel.querySelector('[data-layer-media-control]')?.dataset.mediaKind;if(kind==='image'){const img=document.createElement('img');img.src=url;img.alt='';img.loading='lazy';preview.appendChild(img);}else{const video=document.createElement('video');video.src=url;video.muted=true;video.playsInline=true;video.preload='metadata';video.controls=true;preview.appendChild(video);}}else{const empty=document.createElement('span');empty.className='fpi-layer-editor__media-empty';empty.textContent=(root.dataset.language||'').toLowerCase().startsWith('fa')?'هنوز رسانه‌ای انتخاب نشده است':'No media selected';preview.appendChild(empty);}}}refresh(root,{preserveInspector:true});});}
    const mediaWidget=mediaField.closest('joomla-field-media')||mediaField.closest('.field-media-wrapper')||mediaField.parentElement?.closest('.field-media-wrapper');
    const pickButton=panel.querySelector('[data-layer-media-pick]');
    if(pickButton){pickButton.addEventListener('click',()=>{const nativeButton=mediaWidget?.querySelector('.button-select,button.button-select,[data-button-select],button[aria-label*="Select"],button[title*="Select"]');if(nativeButton){nativeButton.click();return;}const candidates=mediaWidget?Array.from(mediaWidget.querySelectorAll('button,[role="button"]')):[];const select=candidates.find(button=>/select|browse|انتخاب|رسانه/i.test((button.getAttribute('aria-label')||'')+' '+(button.getAttribute('title')||'')+' '+(button.textContent||'')));if(select){select.click();return;}mediaField.focus();mediaField.click();});}
    const clear=panel.querySelector('[data-layer-media-clear]');
    if(clear)clear.addEventListener('click',()=>{mediaControl.value='';syncMedia();mediaControl.focus();});
   }else{
    mediaControl.disabled=true;
    const pick=panel.querySelector('[data-layer-media-pick]');if(pick)pick.disabled=true;
    if(clearButton)clearButton.disabled=true;
   }
  }
  const selectionCount=panel.querySelector('[data-layer-selection-count]');
  if(selectionCount){const count=(root._fpiSelectedRows||[row]).filter(item=>layerRows(findSlide(root)).includes(item)).length;selectionCount.textContent=isFa?count+' لایه انتخاب شده':' '+count+' selected';}
  panel.querySelectorAll('[data-responsive-control]').forEach(control=>{
   const save=()=>{
    const key=control.dataset.responsiveControl;
    const nextValue=control.type==='number'?Number(control.value):control.value;
    const applySelected=panel.querySelector('[data-apply-selected]')?.checked;
    const targets=applySelected?(root._fpiSelectedRows||[row]).filter(item=>layerRows(findSlide(root)).includes(item)):[row];
    targets.forEach(target=>{const targetModel=modelForRow(target);targetModel.devices[activeDevice(target)][key]=nextValue;saveModel(target,targetModel);});
    // Keep the inspector DOM alive while typing; rebuilding it on every input
    // loses focus and can make device-specific edits appear to overwrite each other.
    refresh(root,{preserveInspector:true});
   };
   control.addEventListener('input',save);
   control.addEventListener('change',save);
  });
  panel.querySelectorAll('[data-layer-visible]').forEach(control=>control.addEventListener('change',()=>{
   const radios=row.querySelectorAll('input[type=radio][name$="[l_'+control.dataset.layerVisible+']"]');
   radios.forEach(r=>{r.checked=r.value===(control.checked?'1':'0');if(r.checked)dispatch(r);});
   refresh(root);
  }));
 };
 const alignLayer=(root,row,alignment)=>{
  const stage=root.querySelector('.fpi-layer-editor__stage');
  const node=Array.from(root.querySelectorAll('[data-preview-layer]')).find(item=>Number(item.dataset.layerIndex)===layerRows(findSlide(root)).indexOf(row));
  if(!stage||!node||stage.clientWidth<=0||stage.clientHeight<=0)return;
  const horizontal=alignment.startsWith('x-');
  const available=horizontal?stage.clientWidth:stage.clientHeight;
  const measured=horizontal?node.offsetWidth:node.offsetHeight;
  const max=Math.max(0,available-measured);
  const position=alignment.endsWith('start')?0:alignment.endsWith('end')?max:Math.round(max/2);
  const percent=available?Math.round(position/available*10000)/100:0;
  const model=modelForRow(row);
  model.devices[activeDevice(row)][horizontal?'x':'y']=percent;
  saveModel(row,model);
  refresh(root,{preserveInspector:true});
 };
 const resolveMediaUrl=(root,raw)=>{
  if(!raw||typeof raw!=='string'||/[\\u0000-\\u001f\\u007f]/.test(raw))return'';
  try{
   const url=new URL(raw,root.dataset.siteRoot||document.baseURI);
   if(!['http:','https:'].includes(url.protocol)||url.username||url.password)return'';
   if(url.origin!==window.location.origin&&url.protocol!=='https:')return'';
   return url.href;
  }catch(_error){return'';}
 };
 const dispatch=(el)=>{if(el)el.dispatchEvent(new Event('input',{bubbles:true}));};
 const setRichContent=(el,html)=>{if(!el)return;const doc=new DOMParser().parseFromString('<div>'+String(html||'')+'</div>','text/html');const allowed=new Set(['SPAN','STRONG','B','EM','I','U','BR','P']);const clean=node=>{[...node.childNodes].forEach(child=>{if(child.nodeType===Node.TEXT_NODE)return;if(child.nodeType!==Node.ELEMENT_NODE||!allowed.has(child.tagName)){const text=document.createTextNode(child.textContent||'');child.replaceWith(text);return;}const style=child.getAttribute('style')||'';child.removeAttribute('style');const safe=[];style.split(';').forEach(rule=>{const m=rule.match(/^\s*(color|background-color)\s*:\s*(#[0-9a-f]{3,8}|rgb\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*\))\s*$/i);if(m)safe.push(m[1].toLowerCase()+':'+m[2]);});if(safe.length)child.setAttribute('style',safe.join(';'));clean(child);});};const root=doc.body.firstElementChild;if(root){clean(root);el.replaceChildren(...[...root.childNodes].map(n=>document.importNode(n,true)));}else el.textContent=String(html||'');};
 const layerTitle=(row,index)=>value(row,'l_content')||({heading:'Heading',button:'Button',image:'Image',video:'Video',shape:'Shape'}[value(row,'l_type')]||('Layer '+(index+1)));
 const setStageGeometry=(root,stage)=>{
  const device=stage.dataset.device||'desktop';
  const width=device==='mobile'?375:device==='tablet'?768:1200;
  const form=root.closest('form')||document;
  const modeField=form.querySelector('[name$="[params][height_mode]"]');
  const mode=modeField&&['fixed','auto','aspect'].includes(modeField.value)?modeField.value:'fixed';
  const fieldName=device==='mobile'?'height_mobile':device==='tablet'?'height_tablet':'height';
  const heightField=form.querySelector('[name$="[params]['+fieldName+']"]');
  const fallback=device==='mobile'?300:device==='tablet'?400:500;
  const height=heightField?clamp(heightField.value,140,1600):fallback;
  stage.style.aspectRatio=mode==='aspect'?'16/9':width+'/'+Math.max(1,height);
  stage.dataset.heightMode=mode;
  const fitField=form.querySelector('[name$="[params][object_fit]"]');
  stage.dataset.objectFit=fitField&&fitField.value==='contain'?'contain':'cover';
  stage.dataset.referenceWidth=String(width);
  const accentField=form.querySelector('[name$="[params][accent_color]"]');
  const textField=form.querySelector('[name$="[params][text_color]"]');
  const validColor=value=>/^#[0-9a-f]{6}$/i.test(value||'');
  if(accentField&&validColor(accentField.value))stage.style.setProperty('--fpi-accent',accentField.value);
  if(textField&&validColor(textField.value))stage.style.color=textField.value;
 };
 const refresh=(root,options={})=>{
  const slide=findSlide(root);if(!slide)return;
  const editors=slide.querySelectorAll(selector);if(editors.length&&editors[0]!==root){root.hidden=true;return;}root.hidden=false;
  const rows=layerRows(slide);const stage=root.querySelector('.fpi-layer-editor__stage');const holder=root.querySelector('[data-preview-layers]');const list=root.querySelector('[data-layer-list]');const bg=root.querySelector('[data-preview-background]');if(!stage||!holder||!list)return;setStageGeometry(root,stage);
  if(stage.clientWidth<=0){holder.replaceChildren();list.replaceChildren();return;}
  if(!root._activeLayerRow||!rows.includes(root._activeLayerRow))root._activeLayerRow=rows[0]||null;
  const active=root._activeLayerRow;
  if(!options.preserveInspector)renderInspector(root,active);
  const textTools=root.querySelector('[data-text-tools]');
  if(textTools)textTools.hidden=!active||['image','video','shape'].includes(value(active,'l_type'));
  const slideType=value(slide,'type');
  const image=resolveMediaUrl(root,value(slide,'image'));
  const poster=resolveMediaUrl(root,value(slide,'video_poster')||value(slide,'image'));
  const localVideo=resolveMediaUrl(root,value(slide,'video'));
  const externalVideo=value(slide,'video_url');
  const form=root.closest('form')||document;
  const objectFitField=form.querySelector('[name$="[params][object_fit]"]');
  const slideFitField=field(slide,'slide_object_fit');
  const globalObjectFit=objectFitField&&objectFitField.value==='contain'?'contain':'cover';
  const slideObjectFit=slideFitField&&['cover','contain'].includes(slideFitField.value)?slideFitField.value:globalObjectFit;
  const shadePreview=root.querySelector('[data-preview-shade]');
  if(shadePreview){
   const colorField=field(slide,'slide_overlay_color');
   const colorToggle=field(slide,'slide_overlay_use_custom');
   const globalColor=form.querySelector('[name$="[params][overlay_color]"]');
   const useCustomColor=colorToggle&&colorToggle.value==='1';
   const chosenColor=useCustomColor&&colorField&&/^#[0-9a-f]{6}$/i.test(colorField.value||'')?colorField.value:(globalColor&&/^#[0-9a-f]{6}$/i.test(globalColor.value||'')?globalColor.value:'#000000');
   const opacityField=field(slide,'slide_overlay_opacity');
   const globalOpacity=form.querySelector('[name$="[params][overlay_opacity]"]');
   const opacityRaw=opacityField&&String(opacityField.value||'').trim()!==''?opacityField.value:(globalOpacity?globalOpacity.value:40);
   const opacity=Number.isFinite(Number(opacityRaw))?Math.max(0,Math.min(90,Number(opacityRaw)))/100:.4;
   shadePreview.style.backgroundColor=chosenColor;
   shadePreview.style.opacity=String(opacity);
  }
  const makeEmbedUrl=(raw)=>{
   if(!raw)return'';
   try{
    const u=new URL(raw,root.dataset.siteRoot||document.baseURI);
    const host=u.hostname.toLowerCase().replace(/^www\./,'');
    let id='';
    if(host==='youtu.be')id=u.pathname.split('/').filter(Boolean)[0]||'';
    else if(host==='youtube.com'||host==='m.youtube.com'||host==='youtube-nocookie.com'){
     id=u.searchParams.get('v')||'';
     if(!id){const parts=u.pathname.split('/').filter(Boolean);if(parts[0]==='embed'||parts[0]==='shorts'||parts[0]==='live')id=parts[1]||'';}
    }
    if(id&&/^[A-Za-z0-9_-]{6,20}$/.test(id))return'https://www.youtube-nocookie.com/embed/'+encodeURIComponent(id)+'?autoplay=0&controls=0&mute=1&playsinline=1';
    if(host==='vimeo.com'||host==='player.vimeo.com'){
     const parts=u.pathname.split('/').filter(Boolean);
     const index=parts[0]==='video'?1:0;
     const videoId=parts[index]&&/^\d+$/.test(parts[index])?parts[index]:'';
     if(videoId){const hash=(parts[index+1]&&/^[A-Za-z0-9]{4,64}$/.test(parts[index+1]))?parts[index+1]:u.searchParams.get('h');return'https://player.vimeo.com/video/'+videoId+(hash?'?h='+encodeURIComponent(hash)+'&':'?')+'autoplay=0&muted=1&title=0&byline=0';}
    }
    if(host==='aparat.com'){
     const match=u.pathname.match(/^\/(?:v|embed)\/([A-Za-z0-9]+)/);
     if(match)return'https://www.aparat.com/embed/'+encodeURIComponent(match[1]);
    }
    if(host==='namasha.com'){
     const match=u.pathname.match(/^\/(?:v|embed)\/([A-Za-z0-9]+)/);
     if(match)return'https://www.namasha.com/embed/'+encodeURIComponent(match[1]);
    }
   }catch(_error){}
   return'';
  };
  if(bg){
   bg.replaceChildren();bg.style.backgroundImage='';
   if(slideType==='image'&&image){
    const media=document.createElement('img');media.className='fpi-layer-editor__slide-media';media.src=image;media.alt='';media.draggable=false;media.style.objectFit=slideObjectFit;bg.appendChild(media);
   }else if(slideType==='video'){
    if(localVideo){
     const media=document.createElement('video');media.className='fpi-layer-editor__slide-media';media.src=localVideo;media.muted=true;media.defaultMuted=true;media.autoplay=true;media.loop=true;media.playsInline=true;media.preload='metadata';media.style.objectFit=slideObjectFit;if(poster)media.poster=poster;bg.appendChild(media);
     const play=media.play();if(play&&typeof play.catch==='function')play.catch(()=>{});
    }else{
     const embed=makeEmbedUrl(externalVideo);
     if(embed){const frame=document.createElement('iframe');frame.className='fpi-layer-editor__slide-media';frame.src=embed;frame.title='Slide video preview';frame.loading='lazy';frame.setAttribute('allow','autoplay; encrypted-media; picture-in-picture');frame.setAttribute('referrerpolicy','strict-origin-when-cross-origin');bg.appendChild(frame);}
     else if(poster){const media=document.createElement('img');media.className='fpi-layer-editor__slide-media';media.src=poster;media.alt='';media.draggable=false;media.style.objectFit=slideObjectFit;bg.appendChild(media);}
    }
   }
  }
  list.replaceChildren();holder.replaceChildren();
  if(!rows.length){const empty=document.createElement('span');empty.className='fpi-layer-editor__empty';empty.textContent=root.dataset.emptyLabel||'Add a layer to start editing';list.appendChild(empty);}
  root.querySelectorAll('[data-layer-action="duplicate"],[data-layer-action="remove"],[data-layer-order]').forEach(button=>button.disabled=rows.length===0);
  rows.forEach((row,index)=>{
   const kind=value(row,'l_type')||'text';const title=layerTitle(row,index);
   const pick=document.createElement('button');pick.type='button';pick.className='btn btn-sm btn-outline-secondary';pick.textContent='↕ '+(index+1)+'. '+title;pick.setAttribute('aria-pressed',row===active?'true':'false');if((root._fpiSelectedRows||[]).includes(row))pick.classList.add('is-multi-selected');pick.setAttribute('aria-roledescription',root.dataset.language?.toLowerCase().startsWith('fa')?'لایه قابل جابه‌جایی':'Draggable layer');pick.draggable=true;pick.dataset.layerSortHandle='1';pick.dataset.layerIndex=String(index);list.appendChild(pick);
   const node=document.createElement('div');
   node.className='fpi-layer-editor__preview-layer';
   node.dataset.kind=kind;
   node.dataset.layerIndex=String(index);
   node.dataset.previewLayer='1';
   node.tabIndex=0;
   node.setAttribute('role','button');
   node.setAttribute('aria-label',(root.dataset.selectLabel||'Select')+' '+title);
   node.setAttribute('aria-pressed',row===active?'true':'false');if((root._fpiSelectedRows||[]).includes(row))node.classList.add('is-multi-selected');
   node.style.insetInlineStart=clamp(value(row,'l_x'),0,100)+'%';
   node.style.top=clamp(value(row,'l_y'),0,100)+'%';
   const configuredZIndex=value(row,'l_z_index');
   node.style.zIndex=String(configuredZIndex!==''?clamp(configuredZIndex,0,1000):index+2);

   const referenceWidth=stage.dataset.device==='mobile'?375:stage.dataset.device==='tablet'?768:1200;
   const scale=stage.clientWidth/referenceWidth;
   const anim=value(row,'l_anim')||'fade';
   const validAnimations=['none','fade','up','down','start','end','zoom'];
   const layerClasses='fpi-slider-pro__layer fpi-anim-'+(validAnimations.includes(anim)?anim:'fade');
   const content=value(row,'l_content');
   const link=value(row,'l_link');
   const makeVisual=(tag,classes)=>{const el=document.createElement(tag);el.className=classes;el.style.position='relative';el.style.inset='auto';el.style.opacity='1';el.style.transform='none';el.style.animation='none';return el;};
   const visualStyles=(el)=>{
    const width=Number(value(row,'l_width')),height=Number(value(row,'l_height'));
    if(width>0)el.style.width=(clamp(width,1,2000)*scale)+'px';
    if(height>0)el.style.height=(clamp(height,1,2000)*scale)+'px';
    const opacity=value(row,'l_opacity');
    if(opacity!==''&&Number(opacity)<100)el.style.filter='opacity('+String(clamp(opacity,0,100)/100)+')';
    const delay=Number(value(row,'l_delay'));if(delay>0)el.style.animationDelay=clamp(delay,0,10000)+'ms';
    const rotate=Number(value(row,'l_rotate'));if(rotate)el.style.rotate=clamp(rotate,-180,180)+'deg';
    const padding=Number(value(row,'l_padding'));if(padding>0)el.style.padding=(clamp(padding,0,60)*scale)+'px';
    const radius=Number(value(row,'l_radius'));if(radius>0)el.style.borderRadius=(clamp(radius,0,100)*scale)+'px';
    const background=value(row,'l_background');if(/^#[0-9a-f]{6}$/i.test(background))el.style.backgroundColor=background;
    const borderWidth=Number(value(row,'l_border_width')),borderColor=value(row,'l_border_color');
    if(borderWidth>0&&/^#[0-9a-f]{6}$/i.test(borderColor))el.style.border=(clamp(borderWidth,0,20)*scale)+'px solid '+borderColor;
    const shadow=value(row,'l_shadow');
    if(shadow==='soft')el.style.boxShadow='0 '+(4*scale)+'px '+(14*scale)+'px rgba(0,0,0,.22)';
    else if(shadow==='strong')el.style.boxShadow='0 '+(8*scale)+'px '+(26*scale)+'px rgba(0,0,0,.38)';
    const size=Number(value(row,'l_size'));if(size>0)el.style.fontSize=(clamp(size,8,200)*scale)+'px';
    const weight=value(row,'l_weight');if(['400','500','600','700','800','900'].includes(weight))el.style.fontWeight=weight;
    const lineHeight=Number(value(row,'l_line_height'));if(lineHeight>=0.8&&lineHeight<=3)el.style.lineHeight=String(lineHeight);
    const color=value(row,'l_color');
    if(kind==='shape'&&/^#[0-9a-f]{6}$/i.test(color))el.style.backgroundColor=color;
    else if(/^#[0-9a-f]{6}$/i.test(color))el.style.color=color;
   };
   let visual;
   if(kind==='button'){
    visual=makeVisual('span','fpi-slider-pro__button '+layerClasses);
    setRichContent(visual,content||title);
   }else if(kind==='heading'){
    if(link){visual=makeVisual('span',layerClasses+' fpi-slider-pro__layer-link');}
    else{visual=makeVisual('h3',layerClasses);}
    if(link){const heading=document.createElement('h3');heading.className='fpi-slider-pro__layer-heading';setRichContent(heading,content);visual.appendChild(heading);}
    else{setRichContent(visual,content);}
   }else if(kind==='image'){
    if(link){visual=makeVisual('span',layerClasses+' fpi-slider-pro__layer-link');}
    else{visual=makeVisual('img','fpi-layer-img '+layerClasses);}
    if(link){const img=document.createElement('img');img.className='fpi-layer-img';img.src=resolveMediaUrl(root,value(row,'l_image'));img.alt=content;visual.appendChild(img);}
    else{visual.src=resolveMediaUrl(root,value(row,'l_image'));visual.alt=content;}
   }else if(kind==='video'){
    if(link){visual=makeVisual('span',layerClasses+' fpi-slider-pro__layer-link');}
    else{visual=makeVisual('video','fpi-layer-video '+layerClasses);}
    const videoUrl=resolveMediaUrl(root,value(row,'l_video'));
    if(link){const video=document.createElement('video');video.className='fpi-layer-video';video.src=videoUrl;video.controls=true;video.muted=true;video.playsInline=true;video.preload='metadata';visual.appendChild(video);}
    else{visual.src=videoUrl;visual.controls=true;visual.muted=true;visual.playsInline=true;visual.preload='metadata';}
   }else if(kind==='shape'){
    visual=makeVisual(link?'span':'div','fpi-layer-shape '+layerClasses+(link?' fpi-slider-pro__layer-link':''));
    visual.setAttribute('aria-hidden','true');
   }else{
    if(link){visual=makeVisual('span',layerClasses+' fpi-slider-pro__layer-link');}
    else{visual=makeVisual('div',layerClasses);}
    setRichContent(visual,content||title);
   }
   visualStyles(visual);
   if(kind==='button'){
    visual.style.minHeight=(46*scale)+'px';
    visual.style.padding=(12*scale)+'px '+(26*scale)+'px';
    if(!Number(value(row,'l_radius')))visual.style.borderRadius=(12*scale)+'px';
    visual.style.borderWidth=(1*scale)+'px';
   }else if(kind==='shape'){
    visual.style.minWidth=(24*scale)+'px';
    visual.style.minHeight=(18*scale)+'px';
    if(!Number(value(row,'l_radius')))visual.style.borderRadius=(12*scale)+'px';
   }
   const previewImage=kind==='image'?(link?visual.querySelector('img'):visual):null;
   if(previewImage){
    const fitImage=()=>{if(!previewImage.naturalWidth||!previewImage.naturalHeight)return;
     const hasWidth=Number(value(row,'l_width'))>0,hasHeight=Number(value(row,'l_height'))>0;
     if(!hasWidth)previewImage.style.width=(previewImage.naturalWidth*scale)+'px';
     if(!hasHeight)previewImage.style.height=(previewImage.naturalHeight*scale)+'px';
    };
    if(previewImage.complete)fitImage();else previewImage.addEventListener('load',fitImage,{once:true});
   }
   if(kind==='heading'&&link){
    const heading=visual.querySelector('h3');if(heading){heading.style.margin='0';heading.style.color='inherit';heading.style.font='inherit';heading.style.lineHeight='inherit';}
   }
   const visible=value(row,stage.dataset.device==='mobile'?'l_mobile':stage.dataset.device==='tablet'?'l_tablet':'l_desktop');
   if(visible==='0')node.hidden=true;
   node.appendChild(visual);
   if(row===active){
    const handle=document.createElement('span');handle.className='fpi-layer-editor__resize';handle.dataset.resizeHandle='';
    handle.setAttribute('aria-label',root.dataset.resizeLabel||'Resize layer');node.appendChild(handle);
   }
   holder.appendChild(node);
  });
 };
 const refreshAll=()=>document.querySelectorAll(selector).forEach(refresh);
 const editorOf=(target)=>target&&target.closest?target.closest(selector):null;
 const editorForControl=(target)=>{const slide=findSlide(target);return slide?slide.querySelector(selector):null;};
 const textColorStatus=(root,message)=>{const status=root&&root.querySelector('[data-text-color-status]');if(status)status.textContent=message||'';};
 const editorForActiveText=(root)=>{
  const slide=findSlide(root);const rows=layerRows(slide);const row=root._activeLayerRow||rows[0]||null;
  if(!row||!['text','heading','button'].includes(value(row,'l_type')))return null;
  const input=field(row,'l_content');const editor=input&&window.tinymce&&window.tinymce.get(input.id);
  return editor?{row,input,editor}:null;
 };
 const rememberTextSelection=(root)=>{
  const target=editorForActiveText(root);
  if(!target){root._fpiTextSelection=null;textColorStatus(root,root.dataset.textColorUnavailable||'Select text in the layer editor first');return;}
  try{
   const selected=target.editor.selection.getContent({format:'text'});
   if(!String(selected||'').trim()){root._fpiTextSelection=null;textColorStatus(root,root.dataset.textColorEmpty||'Select a word or phrase first');return;}
   root._fpiTextSelection={row:target.row,editor:target.editor,bookmark:target.editor.selection.getBookmark(2,true),text:selected};
   textColorStatus(root,root.dataset.textColorSelect||'Selection ready');
  }catch(_error){root._fpiTextSelection=null;textColorStatus(root,root.dataset.textColorUnavailable||'The text editor is not ready');}
 };
 const applySelectedTextColor=(root,color)=>{
  const saved=root._fpiTextSelection;const target=editorForActiveText(root);
  if(!/^#[0-9a-f]{6}$/i.test(String(color||''))){textColorStatus(root,root.dataset.textColorUnavailable||'Invalid color');return;}
  if(!saved||!target||saved.row!==target.row||saved.editor!==target.editor||!String(saved.text||'').trim()){
   textColorStatus(root,root.dataset.textColorEmpty||'Select a word or phrase first');return;
  }
  try{
   target.editor.focus();
   if(saved.bookmark)target.editor.selection.moveToBookmark(saved.bookmark);
   target.editor.execCommand('ForeColor',false,String(color).toLowerCase());
   target.editor.save();
   target.input.dispatchEvent(new Event('input',{bubbles:true}));
   target.input.dispatchEvent(new Event('change',{bubbles:true}));
   root._fpiTextSelection=null;
   textColorStatus(root,root.dataset.textColorApplied||'Text color applied');
   refresh(root);
  }catch(_error){textColorStatus(root,root.dataset.textColorUnavailable||'Could not apply this color');}
 };
 document.addEventListener('pointerdown',e=>{
  const control=e.target.closest&&e.target.closest('[data-text-color],[data-apply-text-color],[data-quick-text-color]');
  if(!control)return;const root=editorOf(control);if(!root)return;
  if(control.matches('[data-text-color]')||control.matches('[data-quick-text-color]')||!root._fpiTextSelection)rememberTextSelection(root);
 });
 if(window.tinymce){const bindTinyEditor=editor=>{if(!editor||editor._fpiLayerBound)return;editor._fpiLayerBound=true;editor.on('input change keyup',()=>{const root=editorForControl(editor.getElement());if(root)refresh(root);});};(window.tinymce.editors||[]).forEach(bindTinyEditor);if(typeof window.tinymce.on==='function')window.tinymce.on('AddEditor',event=>bindTinyEditor(event.editor));}
 document.addEventListener('input',e=>{if(e.target.closest&&e.target.closest('[data-fpi-inline-editing="1"]'))return;if(e.target.dataset?.fpiLayerMediaSync==='1')return;if(e.target.closest&&e.target.closest('[data-layer-media],[data-responsive-control]'))return;if(e.target.matches&&e.target.matches('.fpi-responsive-model'))return;const root=editorOf(e.target)||editorForControl(e.target);if(root)refresh(root);});
 document.addEventListener('change',e=>{if(e.target.closest&&e.target.closest('[data-fpi-inline-editing="1"]'))return;if(e.target.dataset?.fpiLayerMediaSync==='1')return;if(e.target.closest&&e.target.closest('[data-layer-media],[data-responsive-control]'))return;if(e.target.matches&&e.target.matches('.fpi-responsive-model'))return;const root=editorOf(e.target)||editorForControl(e.target);if(root)refresh(root);});
 const actionStatus=(root,message)=>{const el=root.querySelector('[data-layer-action-status]');if(el)el.textContent=message||'';};
 const copyLayerValues=(source,target)=>{
  const controls=source.querySelectorAll('input[name],select[name],textarea[name]');
  controls.forEach(old=>{const match=old.name.match(/\[([^\]]+)\]$/);if(!match)return;const key=match[1];if(key==='layer_editor')return;const fresh=field(target,key);if(!fresh)return;
   // TinyMCE keeps live content separately from its backing textarea until sync/save.
   let currentValue=old.value;
   if(key==='l_content'&&window.tinymce){const sourceEditor=window.tinymce.get(old.id);if(sourceEditor)currentValue=sourceEditor.getContent();}
   if(old.type==='radio'){if(!old.checked)return;const radios=target.querySelectorAll('input[type=radio][name$="['+key+']"]');radios.forEach(r=>{r.checked=r.value===old.value;});}
   else if(old.type==='checkbox'){fresh.checked=old.checked;}
   else{fresh.value=currentValue;}
   dispatch(fresh);fresh.dispatchEvent(new Event('change',{bubbles:true}));
   if(key==='l_content'&&window.tinymce){const targetEditor=window.tinymce.get(fresh.id);if(targetEditor)targetEditor.setContent(currentValue||'');}
  });
 };
 const repeatableGroup=row=>row&&row.closest('.subform-repeatable-group');
 const findControl=(group,kind)=>{
  const selectors=kind==='add'?['.group-add','button[data-group-add]','[data-button="add"]']:['.group-remove','button[data-group-remove]','[data-button="remove"]'];
  for(const selector of selectors){const found=(kind==='add'?group.parentElement:group).querySelector(selector);if(found)return found;}
  return null;
 };
 const controlSnapshot=(row)=>{
  const map=new Map();
  row.querySelectorAll('input[name],select[name],textarea[name]').forEach(el=>{
   const match=el.name.match(/\[([^\]]+)\]$/);if(!match||match[1]==='layer_editor')return;
   const key=match[1];if(!map.has(key))map.set(key,[]);
   map.get(key).push({type:el.type||el.tagName.toLowerCase(),value:el.value,checked:!!el.checked,selected:Array.from(el.options||[]).map(option=>!!option.selected)});
  });
  return map;
 };
 const swapLayerValues=(first,second)=>{
  const a=controlSnapshot(first),b=controlSnapshot(second);
  for(const [key,left] of a){const right=b.get(key);if(!right||left.length!==right.length)continue;
   const leftEls=Array.from(first.querySelectorAll('input[name],select[name],textarea[name]')).filter(el=>el.name.endsWith('['+key+']'));
   const rightEls=Array.from(second.querySelectorAll('input[name],select[name],textarea[name]')).filter(el=>el.name.endsWith('['+key+']'));
   left.forEach((state,index)=>{
    const x=leftEls[index],y=rightEls[index];if(!x||!y)return;
    if(state.type==='radio'||state.type==='checkbox'){const old=x.checked;x.checked=right[index].checked;y.checked=old;}
    else if(x.tagName==='SELECT'&&x.multiple){const old=state.selected;x.options&&Array.from(x.options).forEach((option,i)=>option.selected=right[index].selected[i]||false);y.options&&Array.from(y.options).forEach((option,i)=>option.selected=old[i]||false);}
    else{const old=x.value;x.value=right[index].value;y.value=old;}
    x.dispatchEvent(new Event('input',{bubbles:true}));x.dispatchEvent(new Event('change',{bubbles:true}));
    y.dispatchEvent(new Event('input',{bubbles:true}));y.dispatchEvent(new Event('change',{bubbles:true}));
   });
  }
 };
 const moveLayer=(root,direction)=>{
  const slide=findSlide(root);const rows=layerRows(slide);const active=root._activeLayerRow||rows[0]||null;const index=rows.indexOf(active);if(index<0||rows.length<2)return;
  let targetIndex=index;
  if(direction==='up')targetIndex=Math.max(0,index-1);
  else if(direction==='down')targetIndex=Math.min(rows.length-1,index+1);
  else if(direction==='top')targetIndex=rows.length-1;
  else if(direction==='bottom')targetIndex=0;
  if(targetIndex===index)return;
  const step=targetIndex<index?-1:1;let cursor=index;
  while(cursor!==targetIndex){const next=cursor+step;swapLayerValues(rows[cursor],rows[next]);cursor=next;}
  root._activeLayerRow=rows[targetIndex];refresh(root);
 };
 const moveLayerToIndex=(root,sourceIndex,targetIndex)=>{
  const slide=findSlide(root);const rows=layerRows(slide);
  if(!Number.isInteger(sourceIndex)||!Number.isInteger(targetIndex)||sourceIndex<0||targetIndex<0||sourceIndex>=rows.length||targetIndex>=rows.length||sourceIndex===targetIndex)return;
  const step=targetIndex<sourceIndex?-1:1;let cursor=sourceIndex;
  while(cursor!==targetIndex){const next=cursor+step;swapLayerValues(rows[cursor],rows[next]);cursor=next;}
  root._activeLayerRow=rows[targetIndex];root._fpiDraggingLayerIndex=null;refresh(root);
  root.querySelector('[data-layer-list] [data-layer-index="'+targetIndex+'"]')?.focus();
 };
 const findLayerAddControl=(slide)=>{
  if(!slide)return null;
  const manager=slide.querySelector('.fpi-layer-manager');
  const layersInput=slide.querySelector('[name$="[layers]"]');
  const fieldGroup=layersInput&&layersInput.closest('.control-group');
  const scopes=[manager,manager&&manager.parentElement,fieldGroup,fieldGroup&&fieldGroup.parentElement,slide].filter(Boolean);
  for(const scope of scopes){
   for(const selector of ['.group-add','button[data-group-add]','[data-button="add"]']){const button=scope.querySelector(selector);if(button)return button;}
  }
  return null;
 };
 const runLayerAction=(root,kind)=>{
  const slide=findSlide(root);if(!slide)return;
  const rows=layerRows(slide);const active=root._activeLayerRow||rows[0]||null;
  if(kind==='add'){
   const add=findLayerAddControl(slide);if(!add){actionStatus(root,'');return;}
   const before=new Set(rows);add.click();let attempts=0;
   const finish=()=>{const updated=layerRows(slide);const created=updated.find(row=>!before.has(row));if(created){root._activeLayerRow=created;refresh(root);return;}if(++attempts<15)setTimeout(finish,60);};setTimeout(finish,60);return;
  }
  if(!active)return;
  const group=repeatableGroup(active);if(!group){actionStatus(root,'');return;}
  if(kind==='remove'){
   const remove=findControl(group,'remove');if(!remove){actionStatus(root,'');return;}
   remove.click();setTimeout(()=>{const rows=layerRows(slide);root._activeLayerRow=rows[Math.max(0,rows.length-1)]||null;refresh(root);},80);return;
  }
  if(kind==='duplicate'){
   // Joomla repeatable subforms do not place the add control consistently beside the active row.
   const add=findLayerAddControl(slide);if(!add){actionStatus(root,'');return;}
   const before=new Set(layerRows(slide));add.click();let attempts=0;
   const finish=()=>{const rows=layerRows(slide);const created=rows.find(row=>!before.has(row));if(created){copyLayerValues(active,created);root._activeLayerRow=created;refresh(root);return;}if(++attempts<12)setTimeout(finish,60);};setTimeout(finish,60);
  }
 };
 document.addEventListener('click',e=>{
  const quickColor=e.target.closest&&e.target.closest('[data-quick-text-color]');
  const applyColor=e.target.closest&&e.target.closest('[data-apply-text-color]');
  if(quickColor||applyColor){const root=editorOf(quickColor||applyColor);if(root){const picker=root.querySelector('[data-text-color]');const color=quickColor?quickColor.dataset.quickTextColor:(picker&&picker.value);if(picker&&quickColor)picker.value=color;applySelectedTextColor(root,color);}return;}
  const alignmentButton=e.target.closest&&e.target.closest('[data-layer-align]');
  if(alignmentButton){const root=editorOf(alignmentButton);if(root){const rows=layerRows(findSlide(root));const row=root._activeLayerRow||rows[0];if(row)alignLayer(root,row,alignmentButton.dataset.layerAlign);}return;}
  const orderButton=e.target.closest&&e.target.closest('[data-layer-order]');
  if(orderButton){const root=editorOf(orderButton);if(root)moveLayer(root,orderButton.dataset.layerOrder);return;}
  const actionButton=e.target.closest&&e.target.closest('[data-layer-action]');
  if(actionButton){const root=editorOf(actionButton);if(root)runLayerAction(root,actionButton.dataset.layerAction);return;}
  const device=e.target.closest&&e.target.closest('button[data-device]');
  if(device){const root=editorOf(device);if(!root)return;const stage=root.querySelector('.fpi-layer-editor__stage');if(!stage)return;stage.dataset.device=device.dataset.device;root.querySelectorAll('.fpi-layer-editor__devices [data-device]').forEach(button=>button.setAttribute('aria-pressed',button===device?'true':'false'));refresh(root);return;}
  const pick=e.target.closest&&e.target.closest('[data-layer-index]');if(!pick)return;const root=editorOf(pick);if(!root)return;const rows=layerRows(findSlide(root));const index=Number(pick.dataset.layerIndex);const selected=rows[index];if(selected){const members=groupRowsFor(rows,selected);if(e.shiftKey&&!pick.matches('[data-preview-layer]')){const current=root._fpiSelectedRows||[];const remove=members.every(item=>current.includes(item));root._fpiSelectedRows=remove?current.filter(item=>!members.includes(item)):[...new Set([...current,...members])];if(!root._fpiSelectedRows.length)root._fpiSelectedRows=[selected];}else{root._fpiSelectedRows=members;}root._activeLayerRow=selected;refresh(root);if(pick.matches('button'))root.querySelector('[data-layer-list] button[data-layer-index="'+index+'"]')?.focus();}
 });
 let draggedLayerButton=null;
 document.addEventListener('dragstart',e=>{
  const pick=e.target.closest&&e.target.closest('[data-layer-sort-handle]');
  if(!pick)return;
  const root=editorOf(pick);if(!root)return;
  draggedLayerButton=pick;root._fpiDraggingLayerIndex=Number(pick.dataset.layerIndex);
  pick.classList.add('is-layer-dragging');
  if(e.dataTransfer){e.dataTransfer.effectAllowed='move';e.dataTransfer.setData('text/plain',String(root._fpiDraggingLayerIndex));}
 });
 document.addEventListener('dragover',e=>{
  const target=e.target.closest&&e.target.closest('[data-layer-sort-handle]');
  if(!target||!draggedLayerButton)return;
  const root=editorOf(target);if(!root||root!==editorOf(draggedLayerButton))return;
  e.preventDefault();if(e.dataTransfer)e.dataTransfer.dropEffect='move';
  root.querySelectorAll('[data-layer-sort-handle].is-layer-drop-target').forEach(item=>item.classList.remove('is-layer-drop-target'));
  target.classList.add('is-layer-drop-target');
 });
 document.addEventListener('drop',e=>{
  const target=e.target.closest&&e.target.closest('[data-layer-sort-handle]');
  if(!target||!draggedLayerButton)return;
  const root=editorOf(target);if(!root||root!==editorOf(draggedLayerButton))return;
  e.preventDefault();
  const sourceIndex=Number(root._fpiDraggingLayerIndex);
  const targetIndex=Number(target.dataset.layerIndex);
  moveLayerToIndex(root,sourceIndex,targetIndex);
  draggedLayerButton=null;
 });
 document.addEventListener('dragend',()=>{
  if(draggedLayerButton){const root=editorOf(draggedLayerButton);draggedLayerButton.classList.remove('is-layer-dragging');if(root){root._fpiDraggingLayerIndex=null;root.querySelectorAll('[data-layer-sort-handle].is-layer-drop-target').forEach(item=>item.classList.remove('is-layer-drop-target'));}}
  draggedLayerButton=null;
 });
 let action=null;
 document.addEventListener('pointerdown',e=>{
  const node=e.target.closest&&e.target.closest('[data-preview-layer]');if(!node)return;const root=editorOf(node);if(!root)return;if(e.target.closest&&e.target.closest('[data-fpi-inline-editing="1"]'))return;const rows=layerRows(findSlide(root));const row=rows[Number(node.dataset.layerIndex)];const stage=root.querySelector('.fpi-layer-editor__stage');if(!row||!stage)return;
  const members=groupRowsFor(rows,row);
  if(e.shiftKey){
   const selected=root._fpiSelectedRows||[];
   const remove=members.every(item=>selected.includes(item));
   root._fpiSelectedRows=remove?selected.filter(item=>!members.includes(item)):[...new Set([...selected,...members])];
   if(!root._fpiSelectedRows.length)root._fpiSelectedRows=[row];
   root._activeLayerRow=row;refresh(root);e.preventDefault();return;
  }
  root._activeLayerRow=row;
  root._fpiSelectedRows=members;
  if(e.detail>=2&&['text','heading','button'].includes(value(row,'l_type'))){const index=Number(node.dataset.layerIndex);refresh(root);const fresh=root.querySelector('[data-preview-layer][data-layer-index="'+index+'"]');const editable=fresh&&fresh.querySelector('.fpi-slider-pro__layer');if(editable){editable.contentEditable='true';editable.dataset.fpiInlineEditing='1';editable.setAttribute('role','textbox');editable.setAttribute('aria-multiline','true');editable.setAttribute('aria-label',(root.dataset.language||'').toLowerCase().startsWith('fa')?'ویرایش مستقیم متن لایه':'Edit layer text directly');editable.spellcheck=true;root._fpiInlineEditing={row,editable};editable.focus();}e.preventDefault();return;}
  const resizing=!!(e.target.closest&&e.target.closest('[data-resize-handle]'));
  const selected=(root._fpiSelectedRows||[row]).filter(item=>rows.includes(item));
  const rect=stage.getBoundingClientRect();
  const groupStart=selected.map(item=>{
   const itemIndex=rows.indexOf(item);
   const itemNode=root.querySelector('[data-preview-layer][data-layer-index="'+itemIndex+'"]');
   const itemRect=itemNode?itemNode.getBoundingClientRect():null;
   const referenceScale=stage.clientWidth/(Number(stage.dataset.referenceWidth)||1200);
   const model=modelForRow(item);
   const deviceState=model.devices[activeDevice(item)]||model.devices.desktop;
   const configuredWidth=Number(deviceState.width)||0;
   const configuredHeight=Number(deviceState.height)||0;
   return {row:item,x:Number(deviceState.x)||0,y:Number(deviceState.y)||0,width:configuredWidth>0?configuredWidth:(itemRect?itemRect.width/(referenceScale||1):24),height:configuredHeight>0?configuredHeight:(itemRect?itemRect.height/(referenceScale||1):20)};
  });
  const referenceScale=stage.clientWidth/(Number(stage.dataset.referenceWidth)||1200);
  const activeDimensions=groupStart.find(item=>item.row===row);
  action={node,root,row,stage,pointerId:e.pointerId,mode:resizing?'resize':'move',startX:e.clientX,startY:e.clientY,startW:activeDimensions?activeDimensions.width*referenceScale:node.getBoundingClientRect().width,startH:activeDimensions?activeDimensions.height*referenceScale:node.getBoundingClientRect().height,scale:referenceScale,groupStart,stageRect:rect,rtl:getComputedStyle(stage).direction==='rtl'};node.classList.add('is-dragging');try{stage.setPointerCapture(e.pointerId);}catch(_error){}refresh(root);e.preventDefault();
 });
 document.addEventListener('pointermove',e=>{
  if(!action||e.pointerId!==action.pointerId)return;const rect=action.stage.getBoundingClientRect();
  if(action.mode==='move'){
   const dx=(action.rtl?action.startX-e.clientX:e.clientX-action.startX)/rect.width*100;
   const dy=(e.clientY-action.startY)/rect.height*100;
   (action.groupStart||[{row:action.row,x:Number(value(action.row,'l_x'))||0,y:Number(value(action.row,'l_y'))||0}]).forEach(item=>{writeValue(item.row,'x',clamp(item.x+dx,0,100));writeValue(item.row,'y',clamp(item.y+dy,0,100));});
  }else{
   const w=Math.round(clamp((action.startW+e.clientX-action.startX)/(action.scale||1),24,2000));
   const h=Math.round(clamp((action.startH+e.clientY-action.startY)/(action.scale||1),20,2000));
   if(action.groupStart&&action.groupStart.length>1){
    const scaleX=clamp(w/Math.max(24,action.startW/(action.scale||1)),0.2,5);
    const scaleY=clamp(h/Math.max(20,action.startH/(action.scale||1)),0.2,5);
    action.groupStart.forEach(item=>{
     writeValue(item.row,'width',Math.round(clamp(item.width*scaleX,24,2000)));
     writeValue(item.row,'height',Math.round(clamp(item.height*scaleY,20,2000)));
    });
   }else{writeValue(action.row,'width',w);writeValue(action.row,'height',h);}
  }
  refresh(action.root);
 });
 const commitInlineEdit=(root,editable,row)=>{
  if(!root||!editable||!row)return;
  const html=editable.innerHTML;
  editable.contentEditable='false';delete editable.dataset.fpiInlineEditing;
  editable.removeAttribute('role');editable.removeAttribute('aria-multiline');
  const input=field(row,'l_content');
  if(input){
   const editor=window.tinymce&&window.tinymce.get(input.id);
   if(editor){editor.setContent(html);editor.save();}
   else{input.value=html;}
   dispatch(input);input.dispatchEvent(new Event('change',{bubbles:true}));
  }
  root._fpiInlineEditing=null;
  actionStatus(root,(root.dataset.language||'').toLowerCase().startsWith('fa')?'متن لایه ذخیره شد؛ برای ثبت نهایی، فرم را ذخیره کنید.':'Layer text updated; save the Joomla form to persist it.');
  refresh(root);
 };
 document.addEventListener('focusout',e=>{
  const editable=e.target.closest&&e.target.closest('[data-fpi-inline-editing="1"]');if(!editable)return;
  const root=editorOf(editable);if(!root)return;
  const state=root._fpiInlineEditing;
  if(state&&state.editable===editable)commitInlineEdit(root,editable,state.row);
 },true);
 const stop=()=>{if(action){action.node.classList.remove('is-dragging');const root=action.root;action=null;refresh(root);}};
 document.addEventListener('pointerup',stop);document.addEventListener('pointercancel',stop);
 document.addEventListener('keydown',e=>{
  const node=e.target.closest&&e.target.closest('[data-preview-layer]');
  if(!node)return;
  const root=editorOf(node);if(!root)return;
  const index=Number(node.dataset.layerIndex);const rows=layerRows(findSlide(root));const row=rows[index];if(!row)return;
  if(e.key==='Enter'||e.key===' '){root._activeLayerRow=row;refresh(root);root.querySelector('[data-preview-layer][data-layer-index="'+index+'"]')?.focus();e.preventDefault();return;}
  if(!['ArrowUp','ArrowDown','ArrowLeft','ArrowRight'].includes(e.key))return;
  root._activeLayerRow=row;e.preventDefault();
  const x=Number(value(row,'x')),y=Number(value(row,'y'));let nx=x,ny=y;
  if(e.key==='ArrowLeft'||e.key==='ArrowRight'){const rtl=getComputedStyle(root.querySelector('.fpi-layer-editor__stage')).direction==='rtl';const delta=e.key==='ArrowLeft'?(rtl?1:-1):(rtl?-1:1);nx=clamp(x+delta,0,100);}
  if(e.key==='ArrowUp')ny=clamp(y-1,0,100);if(e.key==='ArrowDown')ny=clamp(y+1,0,100);
  writeValue(row,'x',nx);writeValue(row,'y',ny);refresh(root);root.querySelector('[data-preview-layer][data-layer-index="'+index+'"]')?.focus();
 });
 const init=()=>refreshAll();if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init,{once:true});else init();
 document.addEventListener('shown.bs.tab',refreshAll);
 document.addEventListener('change',e=>{const typeField=e.target.closest&&e.target.closest('select[name$="[l_type]"]');if(!typeField)return;const row=closestLayerRow(typeField);if(!row)return;const root=editorForControl(typeField);if(root){root._activeLayerRow=row;refresh(root);}});
 document.addEventListener('shown.bs.collapse',refreshAll);
 let sizeObserver=null;if('ResizeObserver' in window){sizeObserver=new ResizeObserver(entries=>{entries.forEach(entry=>{const root=entry.target.closest(selector);if(root&&entry.contentRect.width>0)refresh(root);});});document.querySelectorAll(selector).forEach(root=>{sizeObserver.observe(root);root._fpiResizeObserved=true;});}
 const observer=new MutationObserver(records=>{
  const relevant=records.some(record=>{
   const target=record.target.nodeType===1?record.target:record.target.parentElement;
   if(target&&target.closest(selector))return false;
   const nodes=[...record.addedNodes,...record.removedNodes];
   return nodes.some(node=>node.nodeType===1&&(node.matches('.subform-repeatable-group')||node.querySelector('.subform-repeatable-group')));
  });
  if(relevant){refreshAll();if(sizeObserver)document.querySelectorAll(selector).forEach(root=>{if(!root._fpiResizeObserved){sizeObserver.observe(root);root._fpiResizeObserved=true;}});}
 });
 observer.observe(document.documentElement,{childList:true,subtree:true});
})();
