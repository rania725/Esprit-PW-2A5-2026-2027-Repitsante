/**
 * [RECONSTRUIT — Aziz / medazizabdelleoui]
 * Gestion de l'espace compte & mes demandes de don sur l'API unifiée (api.php).
 */
document.addEventListener('DOMContentLoaded', async () => {
    const notice = (msg, ok = true) => {
        let el = document.getElementById('compte-notice');
        if (!el) {
            el = document.createElement('div');
            el.id = 'compte-notice';
            el.style.cssText = 'margin:16px auto;max-width:720px;padding:12px 16px;border-radius:10px;font-weight:600;';
            document.body.prepend(el);
        }
        el.textContent = msg;
        el.style.background = ok ? '#e1fbfc' : '#fff0f7';
        el.style.color = ok ? '#078b96' : '#c74747';
        el.style.border = ok ? '1px solid #00aeb6' : '1px solid #f32972';
    };

    const getCsrf = async () => {
        const res = await fetch('api.php?action=csrf', { credentials: 'same-origin' });
        const data = await res.json();
        return data.token || '';
    };

    const postJson = async (action, payload) => {
        const token = await getCsrf();
        const res = await fetch(`api.php?action=${encodeURIComponent(action)}`, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': token,
            },
            body: JSON.stringify(payload),
        });
        const data = await res.json();
        if (!res.ok) throw new Error(data.message || 'Erreur serveur');
        return data;
    };

    const container = document.getElementById('mes-demandes-don');
    if (container) {
        try {
            const res = await fetch('api.php?action=don_mes_demandes', { credentials: 'same-origin' });
            const data = await res.json();
            if (!res.ok) {
                container.innerHTML = '<p>Connectez-vous depuis <a href="index.php?action=login">l’espace Répit Santé</a> pour gérer vos demandes de don.</p>';
                return;
            }
            const rows = data.demandes || [];
            if (!rows.length) {
                container.innerHTML = '<p>Aucune demande de don associée à votre compte pour le moment.</p>';
                return;
            }
            container.innerHTML = rows.map(d => `
                <article class="card" style="padding:14px;margin-bottom:10px;border:1px solid #f5c9dd;border-radius:12px;">
                    <strong>${d.nom}</strong> — Groupe <strong>${d.type_sang}</strong> (${d.quantite} poche(s)) · Statut : <em>${d.statut}</em>
                    <button type="button" data-delete-don="${d.id}" style="margin-left:12px;color:#c74747;">Supprimer</button>
                </article>
            `).join('');
            container.querySelectorAll('[data-delete-don]').forEach(btn => {
                btn.addEventListener('click', async () => {
                    if (!confirm('Supprimer cette demande ?')) return;
                    try {
                        await postJson('don_delete', { id: Number(btn.dataset.deleteDon) });
                        btn.closest('article').remove();
                        notice('Demande supprimée.');
                    } catch (err) {
                        notice(err.message, false);
                    }
                });
            });
        } catch (err) {
            notice(err.message, false);
        }
    }
});
