import fs from 'node:fs/promises';
import { installNode } from '@oai/granola/node';
installNode();
const { Presentation } = await import('@oai/artifact-tool');
const input = 'C:/Users/User/Downloads/_workspace_FurniCraft_Final_Defense_v3 (1).pptx';
const out = 'C:/ashproject/furnicraft-system/.build/pptx-review/before';
await fs.mkdir(out,{recursive:true});
const p=await Presentation.load(input);
console.log('slides',p.slides.items.length);
const insp=await p.inspect({kind:'slide,textbox,image,shape,table,chart,notes,layout',maxChars:50000});
await fs.writeFile(out+'/inspect.txt', typeof insp==='string'?insp:JSON.stringify(insp,null,2));
for (let i=0;i<p.slides.items.length;i++){
 const png=await p.slides.items[i].export({format:'png',scale:0.75});
 await fs.writeFile(`${out}/slide-${String(i+1).padStart(2,'0')}.png`,new Uint8Array(await png.arrayBuffer()));
}
const montage=await p.export({format:'png',montage:true,scale:0.4});
await fs.writeFile(out+'/montage.png',new Uint8Array(await montage.arrayBuffer()));
