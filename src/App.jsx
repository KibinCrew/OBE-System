import { useState } from 'react';
import './theme.css';

const API = 'http://localhost:8000/api';
// label, path, method, fields, roles
const ACTIONS = [
  ['Add user', '/users', 'POST', ['name', 'email', 'password', 'role', 'assignments'], ['admin']],
  ['Users', '/users', 'GET', [], ['admin']],
  ['Deactivate user', '/users/:id/deactivate', 'PATCH', ['id'], ['admin']],
  ['Activity logs', '/logs', 'GET', [], ['admin']],
  ['Add curriculum / course / outcome', '/outcomes', 'POST', ['type', 'code', 'title', 'parent'], ['chair', 'facilitator', 'lead']],
  ['Outcomes', '/outcomes', 'GET', [], ['chair', 'facilitator', 'lead', 'dean', 'faculty']],
  ['Draft CO-PO mapping', '/mappings', 'POST', ['course', 'co', 'po'], ['lead']],
  ['Mappings', '/mappings', 'GET', [], ['lead', 'facilitator', 'chair', 'dean']],
  ['Review / endorse / approve', '/mappings/:id/advance', 'POST', ['id'], ['facilitator', 'chair', 'dean']],
  ['Encode mean score', '/scores', 'POST', ['course', 'co', 'section', 'term', 'students', 'mean'], ['faculty', 'lead']],
  ['PO attainment', '/attainment', 'GET', ['term'], ['chair', 'dean', 'facilitator']],
  ['CO attainment', '/co-report', 'GET', ['term'], ['chair', 'dean']],
];

export default function App() {
  const [session, setSession] = useState(null);
  const [rows, setRows] = useState([]);
  const [message, setMessage] = useState('');
  const [page, setPage] = useState(0);

  async function call(path, method, data) {
    setMessage('');
    const query = method === 'GET' ? '?' + new URLSearchParams(data) : '';
    try {
      const res = await fetch(API + path + query, {
        method,
        headers: {
          Accept: 'application/json', 'Content-Type': 'application/json',
          ...(session && { Authorization: `Bearer ${session.token}` }),
        },
        body: method === 'GET' ? undefined : JSON.stringify(data),
      });
      const body = await res.json();
      if (!res.ok) throw new Error(body.message);
      return body;
    } catch (e) {
      setMessage(e.message);
    }
  }

  function submit(e, path, method) {
    e.preventDefault();
    const data = Object.fromEntries(new FormData(e.target));
    if (data.assignments !== undefined) data.assignments = data.assignments.split(',').map((s) => s.trim()).filter(Boolean);
    const url = path.replace(':id', data.id);
    call(url, method, path === '/scores' ? { rows: [data] } : data).then((body) => {
      if (!body) return;
      if (method === 'GET') setRows(body);
      else setMessage('Done.');
    });
  }

  async function importCsv(e) {
    const file = e.target.files[0];
    if (!file) return;
    const [head, ...lines] = (await file.text()).trim().split(/\r?\n/);
    const keys = head.split(',').map((k) => k.trim());
    const data = lines.map((l) => Object.fromEntries(l.split(',').map((v, i) => [keys[i], v.trim()])));
    const body = await call('/scores', 'POST', { rows: data });
    if (body) setMessage(`Saved ${body.saved} score(s).`);
    e.target.value = '';
  }

  const brand = (
    <div className="brand"><span className="crest">H</span>
      <div><b>SNAMS</b><small>OUTCOMES MANAGEMENT</small></div></div>
  );

  if (!session) {
    return (
      <form className="card login" onSubmit={async (e) => {
        e.preventDefault();
        const body = await call('/login', 'POST', Object.fromEntries(new FormData(e.target)));
        if (body) setSession(body);
      }}>
        {brand}
        <input className="inp" name="email" type="email" placeholder="Email" required />
        <input className="inp" name="password" type="password" placeholder="Password" required />
        <button className="btn primary">Log in</button>
        {message && <p className="note bad">{message}</p>}
      </form>
    );
  }

  const allowed = ACTIONS.filter((a) => a[4].includes(session.role));
  const [label, path, method, fields] = allowed[page] ?? allowed[0];
  const columns = rows.length ? Object.keys(rows[0]) : [];

  function open(i) {
    const [, to, verb, inputs] = allowed[i];
    setPage(i);
    setRows([]);
    setMessage('');
    if (verb === 'GET' && !inputs.length) call(to, verb, {}).then((body) => body && setRows(body));
  }

  async function logout() {
    await call('/logout', 'POST', {});
    setSession(null);
    setRows([]);
    setPage(0);
  }

  return (
    <div className="app">
      <aside className="side">
        {brand}
        <div className="school">Holy Angel University<br />
          <span>School of Nursing and Allied Medical Sciences</span></div>
        <div className="navlabel">WORKSPACE</div>
        <nav className="nav">
          {allowed.map((a, i) => (
            <button key={a[0]} aria-current={i === page ? 'page' : undefined} onClick={() => open(i)}>{a[0]}</button>
          ))}
        </nav>
        <div className="side-foot"><button className="linkbtn" onClick={logout}>Log out</button></div>
      </aside>
      <div className="main">
        <header className="top">
          <div className="crumb">Workspace<i>/</i><b>{label}</b></div>
          <div className="spacer" />
          <span className="tag">{session.role.toUpperCase()}</span>
        </header>
        <main className="content">
          <section className="hero"><div>
            <div className="eyebrow">Outcome-based education</div>
            <h2>{label}</h2>
            <p>Every outcome. A clearer direction.</p>
          </div></section>

          {(method !== 'GET' || fields.length > 0) && (
            <section className="card"><div className="card-h"><h2>Details</h2></div>
              <form key={label} className="card-b" onSubmit={(e) => submit(e, path, method)}>
                <div className="form-grid">
                  {fields.map((f) => (
                    <label className="field" key={f}><span>{f}</span>
                      <input className="inp" name={f} type={f === 'password' ? 'password' : 'text'} /></label>
                  ))}
                  <button className="btn primary">{method === 'GET' ? 'Show' : 'Save'}</button>
                </div>
              </form>
            </section>
          )}
          {path === '/scores' && <p className="note">Import CSV: <input type="file" accept=".csv" onChange={importCsv} /></p>}
          {message && <p className="note info" role="status">{message}</p>}

          {path === '/attainment' && rows.length > 0 && (
            <section className="card"><div className="card-h"><div><h2>Program Outcome snapshot</h2>
              <p>1.00 is highest; a longer bar is better</p></div></div>
              <div className="prog">
                {rows.map((r) => (
                  <div className="prow" key={r.po}><span>{r.po} · {r.descriptor}</span><b>{r.mean ?? '—'}</b>
                    <span className="track"><i style={{ width: r.mean ? `${((5 - r.mean) / 4) * 100}%` : 0 }} /></span></div>
                ))}
              </div>
            </section>
          )}

          {rows.length > 0 && (
            <section className="card"><div className="tw"><table>
              <thead><tr>{columns.map((c) => <th key={c}>{c}</th>)}</tr></thead>
              <tbody>
                {rows.map((r, i) => (
                  <tr key={i}>{columns.map((c) => <td key={c}>{String(r[c] ?? '—')}</td>)}</tr>
                ))}
              </tbody>
            </table></div></section>
          )}
        </main>
      </div>
    </div>
  );
}
