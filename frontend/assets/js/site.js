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
