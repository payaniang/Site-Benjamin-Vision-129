document.querySelectorAll('.countdown').forEach((element) => {
    const target = new Date(element.dataset.date).getTime();
    const dakarDate = new Intl.DateTimeFormat('en-CA', {
        timeZone: 'Africa/Dakar',
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
    });

    const dayNumber = (date) => {
        const parts = dakarDate.formatToParts(date);
        const year = parts.find((part) => part.type === 'year').value;
        const month = parts.find((part) => part.type === 'month').value;
        const day = parts.find((part) => part.type === 'day').value;

        return Date.UTC(Number(year), Number(month) - 1, Number(day));
    };

    const updateCountdown = () => {
        if (target <= Date.now()) {
            element.textContent = 'L’événement a commencé';
            return;
        }

        const days = Math.round((dayNumber(new Date(target)) - dayNumber(new Date())) / 86400000);
        element.textContent = days === 0
            ? 'J-0 · Aujourd’hui'
            : `J-${days} · ${days === 1 ? 'demain' : 'avant le jour J'}`;
    };

    updateCountdown();
    window.setInterval(updateCountdown, 60000);
});

const approvalStatus = document.querySelector('[data-member-approval-check]');
const approvalHeading = document.querySelector('.registration-confirmation-message h1');

document.querySelectorAll('[data-auto-dismiss-notice]').forEach((notice) => {
    window.setTimeout(() => notice.remove(), 2 * 60 * 1000);
});

if (approvalStatus) {
    const checkUrl = approvalStatus.dataset.memberApprovalCheck;
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

    const checkApproval = async () => {
        try {
            const response = await fetch(checkUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                credentials: 'same-origin',
            });

            if (!response.ok) {
                throw new Error(`Vérification impossible (${response.status}).`);
            }

            const result = await response.json();

            if (result.status === 'accepted') {
                window.location.assign(result.redirect);
                return;
            }

            if (result.status === 'refused') {
                if (approvalHeading) {
                    approvalHeading.textContent = 'Demande non acceptée';
                }
                approvalStatus.textContent = 'Votre demande n’a pas été acceptée. Vous pouvez contacter l’association pour en savoir plus.';
                return;
            }

            if (result.status === 'unavailable') {
                if (approvalHeading) {
                    approvalHeading.textContent = 'Demande introuvable';
                }
                approvalStatus.textContent = 'Impossible de retrouver votre demande. Vous pouvez vous connecter si elle a déjà été acceptée.';
                return;
            }

            window.setTimeout(checkApproval, 5000);
        } catch (error) {
            console.error(error);
            approvalStatus.textContent = 'La vérification est momentanément indisponible. Nouvelle tentative dans quelques secondes…';
            window.setTimeout(checkApproval, 10000);
        }
    };

    checkApproval();
}

const profilePhotoDialog = document.querySelector('#profile-photo-dialog');

if (profilePhotoDialog) {
    const profilePhotoPreview = profilePhotoDialog.querySelector('img');
    const closeProfilePhotoDialog = () => profilePhotoDialog.close();

    document.querySelectorAll('.profile-avatar-trigger').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            profilePhotoPreview.src = trigger.dataset.profilePhoto;
            profilePhotoPreview.alt = `Photo de profil de ${trigger.dataset.profileName}`;
            profilePhotoDialog.showModal();
        });
    });

    profilePhotoDialog.addEventListener('click', (event) => {
        if (event.target === profilePhotoDialog) {
            closeProfilePhotoDialog();
        }
    });

    profilePhotoDialog.querySelector('.profile-photo-dialog-close')
        .addEventListener('click', closeProfilePhotoDialog);

    profilePhotoDialog.addEventListener('close', () => {
        profilePhotoPreview.removeAttribute('src');
        profilePhotoPreview.alt = '';
    });
}
