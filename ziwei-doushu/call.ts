/**
* 紫微斗数一键排盘（聊天调用入口）
* 用法:
*./call.sh --date 1990-05-15 --time 10:30 --gender male [--name 张三] [--json]
*./call.sh --date 1990-05-15 --branch 5 --gender 女
* --time 为出生钟表时间(24h)，自动换算时辰；23:xx 按子时换日归次日。
* --branch 直接给时辰地支索引 0=子 1=丑... 11=亥（与 --time 二选一）。
* 日期为公历。输出命盘摘要；--json 输出完整结构化命盘。
*/
import { generateChart} from './lib/ziwei/algorithm';
import { detectPatterns, getMingGongSummary} from './lib/ziwei/patterns';

const BR = ['子','丑','寅','卯','辰','巳','午','未','申','酉','戌','亥'];
const STEMS = ['甲','乙','丙','丁','戊','己','庚','辛','壬','癸'];

function arg(name: string): string | undefined {
const i = process.argv.indexOf('--' + name);
return i >= 0? process.argv[i + 1]: undefined;
}

const dateStr = arg('date');
const genderRaw = arg('gender');
if (!dateStr ||!genderRaw) {
console.error('用法: call.sh --date YYYY-MM-DD (--time HH:MM | --branch 0-11) --gender male|female|男|女 [--name 姓名] [--json]');
process.exit(2);
}
const gender = (genderRaw === 'male' || genderRaw === '男')? 'male'
: (genderRaw === 'female' || genderRaw === '女')? 'female': null;
if (!gender) { console.error('--gender 只能是 male/female/男/女'); process.exit(2);}

let [year, month, day] = dateStr.split('-').map(Number);
let branch: number;
const branchArg = arg('branch');
const timeArg = arg('time');
if (branchArg!== undefined) {
branch = Number(branchArg);
} else if (timeArg) {
const [h, m = 0] = timeArg.split(':').map(Number);
if (!(h >= 0 && h <= 23)) { console.error('--time 小时须 0-23'); process.exit(2);}
branch = Math.floor(((h + 1) % 24) / 2);
if (h === 23) { // 子时换日：归次日
const d = new Date(Date.UTC(year, month - 1, day + 1));
year = d.getUTCFullYear(); month = d.getUTCMonth() + 1; day = d.getUTCDate();
console.error(`注: 23:${String(m).padStart(2,'0')} 按子时换日，排盘日归 ${year}-${month}-${day} 子时`);
}
} else {
console.error('必须给 --time HH:MM 或 --branch 0-11'); process.exit(2);
}

const chart = generateChart({ year, month, day, hour: branch, gender, name: arg('name')});

if (process.argv.includes('--json')) {
console.log(JSON.stringify({ chart, patterns: detectPatterns(chart)}, null, 2));
process.exit(0);
}

const li = chart.lunarInfo;
console.log(`${arg('name')? arg('name') + ' · ': ''}${gender === 'male'? '男': '女'} · 公历 ${year}-${month}-${day} ${BR[branch]}时`);
console.log(`农历: ${li.lunarYear}年${li.isLeapMonth? '闰': ''}${Math.abs(li.lunarMonth)}月${li.lunarDay}日 · 四柱(节气): ${(li.fourPillars?? []).join(' ')}`);
console.log(`五行局: ${chart.wuxingJuName} · 命主: ${chart.mingZhu?? '-'} · 身主: ${chart.shenZhu?? '-'} · ${chart.yinYangGender?? ''} · 当前虚岁约 ${chart.currentAge}`);
console.log('');
const order = ['命宫','兄弟','夫妻','子女','财帛','疾厄','迁移','仆役','官禄','田宅','福德','父母'];
for (const name of order) {
const p = chart.palaces.find(x => x.name === name)!;
const majors = p.stars.filter(s => s.type === 'major')
.map(s => s.name + (s.brightnessRaw? `(${s.brightnessRaw})`: '') + (s.siHua? `[化${s.siHua}]`: '')).join(' ');
const minors = p.stars.filter(s => s.type!== 'major')
.map(s => s.name + (s.siHua? `[化${s.siHua}]`: '')).join(' ');
const marks = [p.isMingGong? '命宫': '', p.isShenGong? '身宫': ''].filter(Boolean).join('/');
console.log(`${name}(${STEMS[p.stem]}${BR[p.branch]}${marks && name!== '命宫'? '·' + marks: ''}): ${majors || (p.isEmpty? `空宫(借${p.borrowedFromName?? '对宫'}: ${(p.borrowedStars?? []).join(' ')})`: '无主星')}${minors? ' | ' + minors: ''}${p.daXianAge? ` | 大限${p.daXianAge[0]}-${p.daXianAge[1]}`: ''}`);
}
console.log('');
const summary = getMingGongSummary(chart);
console.log('命宫摘要:', JSON.stringify(summary));
const patterns = detectPatterns(chart);
console.log(`格局(${patterns.length}):`, patterns.map((p: any) => p.name).join('、') || '无显著格局');
const dx = chart.daXians[chart.currentDaXianIndex];
if (dx) console.log(`当前大限: ${dx.startAge}-${dx.endAge}岁，走${dx.palaceName}大限`);
