import {chromium} from "playwright";
import assert from "node:assert/strict";
import {createHmac} from "node:crypto";
import {mkdir} from "node:fs/promises";
import {setTimeout as sleep} from "node:timers/promises";
const base="http://127.0.0.1:4184",out="artifacts/filament-workspace";
await mkdir(out,{recursive:true});
const secrets={320:"JBSWY3DPEHPK3PXP",390:"JBSWY3DPEHPK3PXQ",768:"JBSWY3DPEHPK3PXR",1440:"JBSWY3DPEHPK3PXS"};
function code(secret){
 const alphabet="ABCDEFGHIJKLMNOPQRSTUVWXYZ234567";
 const bits=[...secret].map(ch=>alphabet.indexOf(ch).toString(2).padStart(5,"0")).join("");
 const key=Buffer.from(bits.match(/.{8}/g).map(s=>parseInt(s,2)));
 const step=Buffer.alloc(8);step.writeBigUInt64BE(BigInt(Math.floor(Date.now()/30000)));
 const h=createHmac("sha1",key).update(step).digest(),off=h[h.length-1]&15;
 return String((h.readUInt32BE(off)&0x7fffffff)%1000000).padStart(6,"0");
}
let ready=false;for(let i=0;i<60;i++){try{if((await fetch(base+"/admin/login")).ok){ready=true;break;}}catch{}await sleep(500);}
assert.ok(ready,"Local Laravel browser fixture not ready");
const browser=await chromium.launch({headless:true});
try{
 for(const width of [320,390,768,1440]){
  const ctx=await browser.newContext({viewport:{width,height:900},reducedMotion:"reduce"});
  const page=await ctx.newPage();
  try{
   await ctx.route("**/*",r=>new URL(r.request().url()).origin===base?r.continue():r.abort());
   await page.goto(base+"/admin",{waitUntil:"domcontentloaded"});
   await page.waitForURL("**/admin/login");
   await page.locator('input[type="email"]').fill("fixture-"+width+"@example.test");
   await page.locator('input[type="password"]').fill("Fixture-only-local-password-2026");
   await page.locator('form button[type="submit"]').first().click();
   const otp=page.locator('input[autocomplete="one-time-code"],input[id$=".code"],input[name="code"]').first();
   await otp.waitFor({state:"visible",timeout:15000});
   if(Date.now()%30000>24000)await sleep(7000);
   const authenticated=page.waitForURL(u=>u.pathname==="/admin",{timeout:20000});
   await otp.fill(code(secrets[width]));
   // Filament's OTP input submits automatically when the code is complete.
   // Never click a generic submit button after navigation.
   await authenticated;
   await page.getByText("عملاء الخدمات",{exact:true}).waitFor();
   await page.waitForFunction(()=>Array.from(document.querySelectorAll('img[src*="/brand/logo-"]')).some(img=>img.getClientRects().length&&img.complete&&img.naturalWidth>0));
   await page.getByText("ليست إيرادات محصلة",{exact:false}).waitFor();
   await page.evaluate(()=>document.fonts.ready);
   await page.waitForFunction(()=>Array.from(document.images).some(img=>img.src.endsWith("/brand/account-avatar.svg")&&img.complete&&img.naturalWidth>0&&img.getClientRects().length));
   await page.waitForFunction(()=>Array.from(document.images).filter(img=>img.getClientRects().length&&getComputedStyle(img).visibility!=="hidden").every(img=>img.complete&&img.naturalWidth>0));
   assert.equal(await page.locator('img[src*="ui-avatars.com"]').count(),0,"No external avatar request");
   assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth+2),false,"Dashboard horizontal overflow");
   await page.screenshot({path:out+"/dashboard-"+width+".png",animations:"disabled",fullPage:true});
   const link=page.getByText("مسوقون بالعمولة",{exact:true});
   const href=await link.evaluate(el=>el.closest("a")?.href);
   assert.equal(new URL(href).searchParams.get("filters[kind][value]"),"referral");
   await link.click();
   await page.waitForURL(u=>u.pathname==="/admin/leads"&&u.searchParams.get("filters[kind][value]")==="referral");
   const referral=page.getByText("Fixture Referral",{exact:true});
   await referral.waitFor({state:"visible"});
   const bounds=await referral.boundingBox();
   assert.ok(bounds&&bounds.x>=-1&&bounds.x+bounds.width<=width+2,"Customer name must be inside viewport");
   assert.equal(await page.getByText("Fixture Customer",{exact:true}).count(),0);
   assert.equal(await page.getByText("Fixture Agency",{exact:true}).count(),0);
   assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth+2),false,"Lead table page overflow");
   await page.waitForFunction(()=>Array.from(document.images).filter(img=>img.getClientRects().length&&getComputedStyle(img).visibility!=="hidden").every(img=>img.complete&&img.naturalWidth>0));
   await page.screenshot({path:out+"/referrals-"+width+".png",animations:"disabled",fullPage:true});
   const editLink=page.locator('a[href*="/admin/leads/"][href$="/edit"]').first();
   await editLink.click();
   await page.waitForURL(u=>u.pathname.endsWith("/edit"));
   await page.getByText("03 · طلب المسوق بالعمولة",{exact:true}).waitFor({state:"visible"});
   assert.equal(await page.getByText("03 · تفاصيل الوكالة",{exact:true}).count(),0);
   assert.equal(await page.getByText("03 · احتياجات العميل",{exact:true}).count(),0);
   const attribution=page.locator('input').filter({visible:true});
   assert.ok(await attribution.count()>0);
   const originalName=page.getByRole("textbox",{name:"الاسم",exact:true});
   assert.equal(await originalName.inputValue(),"Fixture Referral");
   assert.equal(await originalName.isDisabled(),true);
   const notes=page.getByRole("textbox",{name:"ملاحظات داخلية"});
   assert.equal(await notes.isEditable(),true);
   assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth+2),false,"Lead detail overflow");
   await page.screenshot({path:out+"/referral-detail-"+width+".png",animations:"disabled",fullPage:true});
   await page.goto(base+"/admin/leads?filters%5Bkind%5D%5Bvalue%5D=agency");
   await page.getByText("Fixture Agency",{exact:true}).waitFor({state:"visible"});
   await page.locator('a[href*="/admin/leads/"][href$="/edit"]').first().click();
   await page.getByText("03 · تفاصيل الوكالة",{exact:true}).waitFor({state:"visible"});
   assert.equal(await page.getByRole("textbox",{name:"اسم الوكالة",exact:true}).inputValue(),"Fixture Studio");
   assert.equal(await page.getByRole("textbox",{name:"UTM Campaign",exact:true}).inputValue(),"fixture-campaign");
   assert.equal(await page.getByText("03 · طلب المسوق بالعمولة",{exact:true}).count(),0);
   assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth+2),false,"Agency detail overflow");
   await page.screenshot({path:out+"/agency-detail-"+width+".png",animations:"disabled",fullPage:true});
   console.log("PASS genuine password + TOTP, dashboard, filtered referral queue and segment-specific lead details "+width);
  }catch(error){await page.screenshot({path:out+'/failure-'+width+'.png',animations:'disabled'});console.error('Fixture failure',width,new URL(page.url()).pathname);throw error;}finally{await ctx.close();}
 }
}finally{await browser.close();}
