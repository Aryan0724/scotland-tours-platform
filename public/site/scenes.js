/* Scotland Tours: generated landscapes that stand in for the owner's photographs until real images are supplied. */
(function(){
  /* Generated landscapes stand in for the owner's photographs. Each scene is a seeded layered-ridge painting. */
  function rng(seed){let s=seed>>>0;return function(){s=(s*1664525+1013904223)>>>0;return s/4294967296}}
  var SCENES={
    hero:{seed:7,sky:["#DCE3E4","#F1EFE8"],sun:[.72,.32],hills:["#9DAAAE","#7F8F8F","#5E7166","#40564A","#2C3F36"],road:true,car:true,loch:false},
    loch:{seed:3,sky:["#D3DCE0","#EEF0EC"],sun:[.3,.28],hills:["#A3AFB3","#86969A","#677A76","#4A5E57"],loch:true},
    glen:{seed:11,sky:["#E3E2DA","#F3F1EA"],sun:[.6,.35],hills:["#B1B4A6","#8E9784","#6C7A64","#53624C","#3E4A39"]},
    coast:{seed:19,sky:["#D7E0E5","#F2F2EE"],sun:[.8,.3],hills:["#A9B6BC","#8A9AA0"],loch:true,sea:true},
    estate:{seed:23,sky:["#E2E1DC","#F4F2EC"],sun:[.4,.3],hills:["#A8B0A6","#86927F","#61705A"],house:true},
    city:{seed:29,sky:["#DADFE2","#F0F0EC"],sun:[.25,.3],hills:["#A7AFB3"],skyline:true},
    car1:{seed:31,sky:["#E4E6E4","#F5F5F2"],sun:[.5,.25],hills:["#B9C0BC","#9AA49E"],road:true,car:true,close:true},
    car2:{seed:37,sky:["#E0E4E3","#F4F4F1"],sun:[.5,.25],hills:["#B6BEBA","#94A09A"],road:true,car:true,close:true,van:true},
    drivers:{seed:41,sky:["#E1E3DE","#F3F2ED"],sun:[.65,.3],hills:["#ABB3AA","#8C978B","#6D7B6B"],road:true}
  };
  function ridge(ctx,w,h,r,base,amp,rough){
    ctx.beginPath();ctx.moveTo(0,h);var y=base;var pts=[];
    for(var x=0;x<=w;x+=w/16){y+= (r()-.5)*amp*rough*.9; y=Math.max(base-amp,Math.min(base+amp*.6,y)); pts.push([x,y]);}
    ctx.lineTo(0,pts[0][1]);
    for(var i=1;i<pts.length;i++){var p=pts[i-1],q=pts[i];ctx.quadraticCurveTo(p[0],p[1],(p[0]+q[0])/2,(p[1]+q[1])/2);}
    ctx.lineTo(w,pts[pts.length-1][1]);ctx.lineTo(w,h);ctx.closePath();ctx.fill();
  }
  function paint(cv){
    var sc=SCENES[cv.dataset.scene];if(!sc)return;
    var dpr=Math.min(window.devicePixelRatio||1,2),rect=cv.getBoundingClientRect();
    var w=Math.max(1,Math.round(rect.width)),h=Math.max(1,Math.round(rect.height));
    cv.width=w*dpr;cv.height=h*dpr;var ctx=cv.getContext("2d");ctx.scale(dpr,dpr);
    var r=rng(sc.seed);
    var g=ctx.createLinearGradient(0,0,0,h);g.addColorStop(0,sc.sky[0]);g.addColorStop(1,sc.sky[1]);ctx.fillStyle=g;ctx.fillRect(0,0,w,h);
    var sg=ctx.createRadialGradient(w*sc.sun[0],h*sc.sun[1],0,w*sc.sun[0],h*sc.sun[1],Math.max(w,h)*.45);
    sg.addColorStop(0,"rgba(255,250,236,.85)");sg.addColorStop(1,"rgba(255,250,236,0)");ctx.fillStyle=sg;ctx.fillRect(0,0,w,h);
    var n=sc.hills.length;
    for(var i=0;i<n;i++){
      ctx.fillStyle=sc.hills[i];
      var base=h*(.38+i*(sc.close?.12:.085));
      ridge(ctx,w,h,r,base,h*(.12-i*.012),1.1-i*.12);
      /* mist between layers */
      var mg=ctx.createLinearGradient(0,base-h*.05,0,base+h*.08);mg.addColorStop(0,"rgba(244,245,243,0)");mg.addColorStop(1,"rgba(244,245,243,"+(.22-i*.03)+")");
      ctx.fillStyle=mg;ctx.fillRect(0,base-h*.05,w,h*.13);
    }
    if(sc.loch){var ly=h*(sc.sea?.62:.7);var lg=ctx.createLinearGradient(0,ly,0,h);lg.addColorStop(0,"#B9C6CB");lg.addColorStop(1,"#8FA3AA");ctx.fillStyle=lg;ctx.fillRect(0,ly,w,h-ly);
      ctx.strokeStyle="rgba(255,255,255,.35)";ctx.lineWidth=1;for(var k=0;k<14;k++){var yy=ly+6+r()*(h-ly-6),xx=r()*w;ctx.beginPath();ctx.moveTo(xx,yy);ctx.lineTo(xx+20+r()*60,yy);ctx.stroke();}
      ctx.fillStyle="#3E5149";ridge(ctx,w,h,r,h*.88,h*.04,.6);}
    if(sc.skyline){ctx.fillStyle="#7D888C";ctx.beginPath();ctx.moveTo(w*.05,h*.74);ctx.bezierCurveTo(w*.2,h*.7,w*.28,h*.42,w*.42,h*.4);ctx.lineTo(w*.6,h*.41);ctx.bezierCurveTo(w*.7,h*.46,w*.75,h*.62,w*.95,h*.74);ctx.closePath();ctx.fill();
      ctx.fillStyle="#666F72";ctx.fillRect(w*.43,h*.33,w*.15,h*.08);ctx.fillRect(w*.47,h*.28,w*.04,h*.06);
      ctx.fillStyle="#8E989B";var x=0;while(x<w){var bw=26+r()*30,bh=h*(.07+r()*.06);ctx.fillRect(x,h*.74-bh,bw,bh);x+=bw+3;}
      ctx.fillStyle="#D3D6D3";ctx.fillRect(0,h*.74,w,h);ctx.fillStyle="#C4C8C5";ctx.fillRect(0,h*.82,w,2);}
    if(sc.house){ctx.fillStyle="#E8E4DA";var hx=w*.38,hy=h*.52,hw=w*.26,hh=h*.16;ctx.fillRect(hx,hy,hw,hh);
      ctx.fillStyle="#9C978C";ctx.beginPath();ctx.moveTo(hx-6,hy);ctx.lineTo(hx+hw/2,hy-hh*.5);ctx.lineTo(hx+hw+6,hy);ctx.fill();
      ctx.fillStyle="#6E7369";for(var c=0;c<5;c++)ctx.fillRect(hx+hw*(.1+c*.17),hy+hh*.3,hw*.07,hh*.4);
      ctx.fillStyle="#4C5E48";ridge(ctx,w,h,r,h*.78,h*.03,.5);}
    if(sc.road){ctx.fillStyle="#6C6F6B";ctx.beginPath();var rx=w*(sc.close?.1:.46);
      ctx.moveTo(rx,h);ctx.bezierCurveTo(w*.5,h*.86,w*.38,h*.78,w*.56,h*(sc.close?.66:.7));ctx.lineTo(w*.575,h*(sc.close?.66:.7));
      ctx.bezierCurveTo(w*.46,h*.8,w*.66,h*.88,w*(sc.close?.95:.74),h);ctx.closePath();ctx.fill();}
    if(sc.car){var cs=sc.close?w*.34:w*.075,cx=sc.close?w*.33:w*.535,cy=sc.close?h*.82:h*.835;drawCar(ctx,cx,cy,cs,sc.van);}
  }
  function drawCar(ctx,x,y,s,van){
    ctx.save();ctx.translate(x,y);
    ctx.fillStyle="rgba(20,28,32,.28)";ctx.beginPath();ctx.ellipse(s*.5,s*.02,s*.55,s*.05,0,0,Math.PI*2);ctx.fill();
    ctx.fillStyle="#1B2428";ctx.beginPath();
    if(van){ctx.moveTo(0,0);ctx.lineTo(0,-s*.22);ctx.lineTo(s*.12,-s*.38);ctx.lineTo(s*.86,-s*.4);ctx.lineTo(s*.98,-s*.2);ctx.lineTo(s,0);}
    else{ctx.moveTo(0,0);ctx.lineTo(s*.02,-s*.15);ctx.lineTo(s*.22,-s*.19);ctx.lineTo(s*.36,-s*.31);ctx.lineTo(s*.7,-s*.31);ctx.lineTo(s*.84,-s*.19);ctx.lineTo(s*.99,-s*.15);ctx.lineTo(s,0);}
    ctx.closePath();ctx.fill();
    ctx.fillStyle="#9DADB3";ctx.beginPath();
    if(van){ctx.moveTo(s*.16,-s*.35);ctx.lineTo(s*.84,-s*.37);ctx.lineTo(s*.92,-s*.22);ctx.lineTo(s*.1,-s*.22);}
    else{ctx.moveTo(s*.39,-s*.285);ctx.lineTo(s*.67,-s*.285);ctx.lineTo(s*.78,-s*.19);ctx.lineTo(s*.28,-s*.19);}
    ctx.closePath();ctx.fill();
    ctx.fillStyle="#0E1416";[s*.22,s*.78].forEach(function(wx){ctx.beginPath();ctx.arc(wx,0,s*.075,0,Math.PI*2);ctx.fill();});
    ctx.restore();
  }
  var cvs=[].slice.call(document.querySelectorAll("canvas[data-scene]"));
  function all(){cvs.forEach(paint)}
  all();var t;window.addEventListener("resize",function(){clearTimeout(t);t=setTimeout(all,150)});
  SCENES.car3={seed:43,sky:["#E1E5E4","#F4F4F1"],sun:[.5,.25],hills:["#B4BDB9","#909C96"],road:true,car:true,close:true,van:true};
  SCENES.car4={seed:47,sky:["#E2E5E6","#F4F4F2"],sun:[.5,.25],hills:["#B8C0BE","#99A39F"],road:true,car:true,close:true};
  SCENES.saloon={seed:53,sky:["#E4E6E4","#F5F5F2"],sun:[.5,.25],hills:["#BCC3BF","#9EA8A2"],road:true,car:true,close:true};
  SCENES.minibus={seed:59,sky:["#E0E4E3","#F4F4F1"],sun:[.5,.25],hills:["#B6BEBA","#94A09A"],road:true,car:true,close:true,van:true};
  SCENES.airport={seed:61,sky:["#D9E0E3","#F1F1ED"],sun:[.7,.3],hills:["#A8B3B6","#8C999C","#6F7F7E","#55665F"],road:true};
  SCENES.links={seed:67,sky:["#D7E0E5","#F2F2EE"],sun:[.8,.3],hills:["#B5BFB2","#94A28C"],loch:true,sea:true};
  window.Scenes={paint:paint,all:function(){cvs=[].slice.call(document.querySelectorAll("canvas[data-scene]"));all();}};
  window.Scenes.all();
})();
