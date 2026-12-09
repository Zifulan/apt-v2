// A stand-in for the Gemini API, for the tests only. It picks its answer from a marker
// ("%% DOC:name") that the test PDFs carry, and counts the calls.
const http = require('http');
const calls = {};
const ANSWERS = {
  summit27: { title_printed: 'ASEAN PLUS THREE LEADERS’ STATEMENT ON STRENGTHENING THE CONNECTIVITY OF REGIONAL SUPPLY CHAINS',
    title: 'ASEAN Plus Three Leaders’ Statement on Strengthening the Connectivity of Regional Supply Chains', document_type: 'leaders_statement',
    meeting_name: '27th ASEAN Plus Three (APT) Summit', meeting_number: '27th', short_name: 'Strengthening the Connectivity of Regional Supply Chains',
    meeting_date: '2024-10-10', place_city: 'Vientiane', place_country: 'Lao PDR', level: 'summit', pillar: 'economic', category_id: 41,
    category_reason: 'Leaders statement of an APT Summit', evidence: { date_quote: 'on 10 October 2024', place_quote: 'in Vientiane, Lao PDR', meeting_quote: 'gathering at the 27th ASEAN Plus Three (APT) Summit' }, needs_review: [] },
  fenced: { title: 'Joint Press Statement of the Twenty-Sixth Meeting of the AMAF Plus Three', document_type: 'joint_press_statement', meeting_date: '2026-10-30',
    place_city: 'Manila', place_country: 'Philippines', level: 'ministerial', pillar: 'economic', category_id: 9999, category_reason: 'AMAF+3', evidence: { date_quote: '30 October 2026', place_quote: null, meeting_quote: null }, needs_review: [] },
  flaky: { title: 'Chair’s Statement of the 29th ASEAN Plus Three Summit', document_type: 'chairmans_statement', meeting_date: '2026-11-17', place_city: 'Manila',
    place_country: 'Philippines', level: 'summit', pillar: 'other', category_id: 41, category_reason: 'Summit', evidence: { date_quote: '17 NOVEMBER 2026', place_quote: 'MANILA, PHILIPPINES', meeting_quote: 'The 29th ASEAN Plus Three (APT) Summit' }, needs_review: [] },
  baddate: { title: 'Statement With A Month Only', document_type: 'other', meeting_date: '2026-10', level: 'other', pillar: 'other', category_id: 41, category_reason: '', evidence: {}, needs_review: [] }
};
http.createServer((req, res) => {
  let body = '';
  req.on('data', d => body += d);
  req.on('end', () => {
    if (!/:generateContent$/.test(req.url)) { res.writeHead(404); return res.end('{}'); }
    const key = req.headers['x-goog-api-key'];
    if (key !== 'test-key') { res.writeHead(403); return res.end('{"error":"bad key"}'); }
    let j; try { j = JSON.parse(body); } catch (e) { res.writeHead(400); return res.end('{}'); }
    const b64 = j.contents[0].parts[0].inlineData.data;
    const m = /%% DOC:(\w+)/.exec(Buffer.from(b64, 'base64').toString('latin1'));
    const name = m ? m[1] : 'unknown';
    calls[name] = (calls[name] || 0) + 1;
    const hasCats = /Category list \(id \| path\):\n\d+ \|/.test(j.systemInstruction.parts[0].text);
    let text;
    if (name === 'flaky' && calls[name] === 1) { res.writeHead(429); return res.end('{"error":"rate limit"}'); }
    if (name === 'garbage') text = 'I am sorry, I could not read this document.';
    else if (name === 'fenced') text = '```json\n' + JSON.stringify(ANSWERS.fenced) + '\n```';
    else if (ANSWERS[name]) text = JSON.stringify(ANSWERS[name]);
    else text = '{}';
    res.writeHead(200, { 'Content-Type': 'application/json' });
    res.end(JSON.stringify({ candidates: [{ content: { parts: [{ text }] } }], _seen: { name, hasCats, calls: calls[name] } }));
  });
}).listen(8097, '127.0.0.1', () => console.log('mock gemini on 8097'));
