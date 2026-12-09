const {chromium}=require('playwright');(async()=>{const b=await chromium.launch();const p=await b.newPage({viewport:{width:1280,height:800}});
await p.goto('http://localhost:8766/');await p.waitForTimeout(1500);await p.click('text=Start for Free');await p.waitForTimeout(1500);await p.screenshot({path:'/tmp/vf2.png'});console.log(p.url());await b.close()})();
