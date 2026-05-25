import { useState, useEffect, useCallback } from 'react';
import { Plus, Pencil, Trash2, ExternalLink, Upload, Download } from 'lucide-react';
import Modal from '../components/Modal';
import ConfirmDialog from '../components/ConfirmDialog';
import MonthYearFilter from '../components/MonthYearFilter';
import CsvImportModal from '../components/CsvImportModal';
import { getSocialPosts, createSocialPost, updateSocialPost, deleteSocialPost, bulkSocialPosts } from '../api';

const MONTHS = ['','Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];

const CSV_COLUMNS = [
  { key: 'title', label: 'Title', required: true, example: 'New Feature Announcement' },
  { key: 'post_date', label: 'Post Date', example: '2026-05-15' },
  { key: 'month', label: 'Month', type: 'number', example: '5' },
  { key: 'year', label: 'Year', type: 'number', example: '2026' },
  { key: 'fb_url', label: 'Facebook URL', example: 'https://facebook.com/...' },
  { key: 'linkedin_url', label: 'LinkedIn URL', example: 'https://linkedin.com/...' },
  { key: 'twitter_url', label: 'Twitter URL', example: 'https://x.com/...' },
  { key: 'notes', label: 'Notes', example: '' },
];

function exportCsv(data) {
  const header = CSV_COLUMNS.map(c => c.label).join(',');
  const rows = data.map(r => CSV_COLUMNS.map(c => `"${(r[c.key] ?? '').toString().replace(/"/g, '""')}"`).join(','));
  const csv = [header, ...rows].join('\n');
  const blob = new Blob([csv], { type: 'text/csv' });
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a'); a.href = url; a.download = 'social-posts.csv'; a.click(); URL.revokeObjectURL(url);
}

function PlatformLink({ url, label, bg, text }) {
  if (!url) return <span className="text-gray-300">—</span>;
  return (
    <a href={url} target="_blank" rel="noreferrer"
      className={`inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-medium ${bg} ${text} hover:opacity-80`}>
      {label} <ExternalLink size={10} />
    </a>
  );
}

const empty = { title: '', post_date: '', month: '', year: '', fb_url: '', linkedin_url: '', twitter_url: '', notes: '' };

export default function SocialMedia() {
  const now = new Date();
  const [filter, setFilter] = useState({ month: now.getMonth() + 1, year: now.getFullYear() });
  const [rows, setRows] = useState([]);
  const [loading, setLoading] = useState(true);
  const [modal, setModal] = useState(null);
  const [deleteId, setDeleteId] = useState(null);
  const [showImport, setShowImport] = useState(false);
  const [form, setForm] = useState(empty);

  const load = useCallback(() => {
    setLoading(true);
    getSocialPosts(filter).then(d => { setRows(d); setLoading(false); }).catch(() => setLoading(false));
  }, [filter.month, filter.year]);

  useEffect(() => { load(); }, [load]);

  function openAdd() { setForm({ ...empty, month: filter.month || '', year: filter.year || '' }); setModal({ mode: 'add' }); }
  function openEdit(r) { setForm({ ...r }); setModal({ mode: 'edit', id: r.id }); }

  async function handleSave() {
    const payload = { ...form, month: form.month ? parseInt(form.month) : null, year: form.year ? parseInt(form.year) : null };
    if (modal.mode === 'add') await createSocialPost(payload);
    else await updateSocialPost(modal.id, payload);
    setModal(null); load();
  }

  async function handleDelete() { await deleteSocialPost(deleteId); setDeleteId(null); load(); }
  const set = (k, v) => setForm(f => ({ ...f, [k]: v }));

  // Counts
  const fbCount = rows.filter(r => r.fb_url).length;
  const liCount = rows.filter(r => r.linkedin_url).length;
  const twCount = rows.filter(r => r.twitter_url).length;

  return (
    <div className="p-6">
      <div className="flex items-center justify-between mb-6">
        <div>
          <h1 className="text-2xl font-bold text-gray-800">Social Media</h1>
          <p className="text-sm text-gray-500 mt-0.5">{rows.length} posts — FB: {fbCount} · LI: {liCount} · TW: {twCount}</p>
        </div>
        <div className="flex items-center gap-3">
          <MonthYearFilter month={filter.month} year={filter.year} onChange={setFilter} />
          <button onClick={() => exportCsv(rows)} className="btn-secondary flex items-center gap-1.5"><Download size={15} /> Export</button>
          <button onClick={() => setShowImport(true)} className="btn-secondary flex items-center gap-1.5"><Upload size={15} /> Import</button>
          <button onClick={openAdd} className="btn-primary flex items-center gap-1.5"><Plus size={15} /> Add Post</button>
        </div>
      </div>

      <div className="bg-white rounded-xl border border-gray-200 overflow-hidden">
        <table className="w-full text-sm">
          <thead className="bg-gray-50 border-b border-gray-200">
            <tr>
              {['Title','Date','Facebook','LinkedIn','Twitter/X'].map(h => (
                <th key={h} className="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wide">{h}</th>
              ))}
              <th className="px-4 py-3 w-20"></th>
            </tr>
          </thead>
          <tbody className="divide-y divide-gray-100">
            {loading ? (
              <tr><td colSpan={6} className="py-12 text-center text-gray-400">Loading...</td></tr>
            ) : rows.length === 0 ? (
              <tr><td colSpan={6} className="py-12 text-center text-gray-400">No social posts yet.</td></tr>
            ) : rows.map(r => (
              <tr key={r.id} className="hover:bg-gray-50 transition-colors">
                <td className="px-4 py-3 max-w-xs"><div className="font-medium text-gray-800 truncate">{r.title}</div></td>
                <td className="px-4 py-3 text-gray-500 whitespace-nowrap">{r.post_date || (r.month ? `${MONTHS[r.month]} ${r.year}` : '—')}</td>
                <td className="px-4 py-3"><PlatformLink url={r.fb_url} label="FB" bg="bg-blue-100" text="text-blue-700" /></td>
                <td className="px-4 py-3"><PlatformLink url={r.linkedin_url} label="LI" bg="bg-sky-100" text="text-sky-700" /></td>
                <td className="px-4 py-3"><PlatformLink url={r.twitter_url} label="𝕏" bg="bg-gray-100" text="text-gray-700" /></td>
                <td className="px-4 py-3">
                  <div className="flex items-center gap-2">
                    <button onClick={() => openEdit(r)} className="text-gray-400 hover:text-blue-500 transition-colors"><Pencil size={14} /></button>
                    <button onClick={() => setDeleteId(r.id)} className="text-gray-400 hover:text-red-500 transition-colors"><Trash2 size={14} /></button>
                  </div>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>

      {modal && (
        <Modal title={modal.mode === 'add' ? 'Add Social Post' : 'Edit Social Post'} onClose={() => setModal(null)} size="lg">
          <div className="space-y-4">
            <div>
              <label className="block text-xs font-medium text-gray-600 mb-1">Title *</label>
              <input value={form.title} onChange={e => set('title', e.target.value)} className="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20" />
            </div>
            <div className="grid grid-cols-3 gap-3">
              <div>
                <label className="block text-xs font-medium text-gray-600 mb-1">Post Date</label>
                <input type="date" value={form.post_date} onChange={e => set('post_date', e.target.value)} className="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20" />
              </div>
              <div>
                <label className="block text-xs font-medium text-gray-600 mb-1">Month</label>
                <input type="number" min="1" max="12" value={form.month} onChange={e => set('month', e.target.value)} className="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20" />
              </div>
              <div>
                <label className="block text-xs font-medium text-gray-600 mb-1">Year</label>
                <input type="number" value={form.year} onChange={e => set('year', e.target.value)} className="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20" />
              </div>
            </div>
            <div>
              <label className="block text-xs font-medium text-gray-600 mb-1">Facebook URL</label>
              <input value={form.fb_url} onChange={e => set('fb_url', e.target.value)} className="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20" placeholder="https://facebook.com/..." />
            </div>
            <div>
              <label className="block text-xs font-medium text-gray-600 mb-1">LinkedIn URL</label>
              <input value={form.linkedin_url} onChange={e => set('linkedin_url', e.target.value)} className="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20" placeholder="https://linkedin.com/..." />
            </div>
            <div>
              <label className="block text-xs font-medium text-gray-600 mb-1">Twitter/X URL</label>
              <input value={form.twitter_url} onChange={e => set('twitter_url', e.target.value)} className="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20" placeholder="https://x.com/..." />
            </div>
            <div>
              <label className="block text-xs font-medium text-gray-600 mb-1">Notes</label>
              <textarea value={form.notes} onChange={e => set('notes', e.target.value)} rows={2} className="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/20 resize-none" />
            </div>
          </div>
          <div className="flex justify-end gap-3 mt-4 pt-4 border-t">
            <button onClick={() => setModal(null)} className="btn-secondary">Cancel</button>
            <button onClick={handleSave} disabled={!form.title} className="btn-primary disabled:opacity-50">
              {modal.mode === 'add' ? 'Add Post' : 'Save Changes'}
            </button>
          </div>
        </Modal>
      )}

      {deleteId && <ConfirmDialog message="Delete this social post?" onConfirm={handleDelete} onCancel={() => setDeleteId(null)} />}
      {showImport && <CsvImportModal title="Social Posts" columns={CSV_COLUMNS} onImport={bulkSocialPosts} onClose={() => { setShowImport(false); load(); }} />}
    </div>
  );
}
