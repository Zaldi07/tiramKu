async function submitProfile(e) {
  e.preventDefault();
  const fd = new FormData(e.target);
  try {
    const res = await apiFetch('../api/auth.php', {
      method: 'POST',
      body: {
        action: 'update_profile',
        nama_lengkap: fd.get('nama_lengkap'),
        no_hp: fd.get('no_hp'),
        nama_usaha: fd.get('nama_usaha'),
        alamat_kebun: fd.get('alamat_kebun'),
      }
    });
    showToast(res.message);
  } catch (err) {
    showToast(err.message, 'error');
  }
}

async function submitPassword(e) {
  e.preventDefault();
  const fd = new FormData(e.target);
  try {
    const res = await apiFetch('../api/auth.php', {
      method: 'POST',
      body: {
        action: 'change_password',
        old_password: fd.get('old_password'),
        new_password: fd.get('new_password'),
      }
    });
    showToast(res.message);
    e.target.reset();
  } catch (err) {
    showToast(err.message, 'error');
  }
}
