const deferredImages = [...document.querySelectorAll('img[data-lazy-src]')];

if ('IntersectionObserver' in window) {
    const imageObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) {
                return;
            }

            const image = entry.target;
            image.src = image.dataset.lazySrc;
            image.removeAttribute('data-lazy-src');
            observer.unobserve(image);
        });
    }, { rootMargin: '500px 0px' });

    deferredImages.forEach((image) => imageObserver.observe(image));
} else {
    deferredImages.forEach((image) => {
        image.src = image.dataset.lazySrc;
        image.removeAttribute('data-lazy-src');
    });
}

const videos = [...document.querySelectorAll('video')];

const prepareVideo = (video) => {
    if (video.dataset.videoPrepared) {
        return;
    }

    video.dataset.videoPrepared = 'true';
    const source = video.querySelector('source[src]');

    if (source) {
        const mediaUrl = new URL(source.src, document.baseURI);

        if (mediaUrl.hostname.endsWith('.blob.vercel-storage.com')) {
            video.crossOrigin = 'anonymous';
        }
    }

    video.preload = 'auto';
    video.load();
};

const createVideoPoster = (video) => {
    if (video.poster || !video.videoWidth || !video.videoHeight) {
        return;
    }

    const canvas = document.createElement('canvas');
    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;
    const context = canvas.getContext('2d');

    if (!context) {
        return;
    }

    try {
        context.drawImage(video, 0, 0, canvas.width, canvas.height);
        video.poster = canvas.toDataURL('image/jpeg', 0.82);
    } catch (error) {
        console.warn('Impossible de créer l’aperçu de cette vidéo.', error);
    }
};

videos.forEach((video) => {
    video.addEventListener('loadeddata', () => {
        createVideoPoster(video);

        if (video.paused && video.poster) {
            video.preload = 'none';
            video.load();
        }
    }, { once: true });
    video.addEventListener('click', () => {
        if (!video.controls || !video.paused) {
            return;
        }

        prepareVideo(video);
        video.play().catch((error) => {
            if (error.name !== 'AbortError') {
                console.error('Impossible de démarrer cette vidéo.', error);
            }
        });
    });
});

if ('IntersectionObserver' in window) {
    const videoLoadObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) {
                return;
            }

            prepareVideo(entry.target);
            observer.unobserve(entry.target);
        });
    }, { rootMargin: '400px 0px' });
    const videoPlaybackObserver = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.intersectionRatio < 0.2) {
                entry.target.pause();
            }
        });
    }, { threshold: [0, 0.2] });

    videos.forEach((video) => {
        videoLoadObserver.observe(video);
        videoPlaybackObserver.observe(video);
    });
} else {
    videos.forEach(prepareVideo);

    let pauseOutsideVideosFrame = false;
    const pauseVideosOutsideFrame = () => {
        if (pauseOutsideVideosFrame) {
            return;
        }

        pauseOutsideVideosFrame = true;
        window.requestAnimationFrame(() => {
            videos.forEach((video) => {
                const bounds = video.getBoundingClientRect();

                if (bounds.bottom <= 0 || bounds.top >= window.innerHeight) {
                    video.pause();
                }
            });
            pauseOutsideVideosFrame = false;
        });
    };

    window.addEventListener('scroll', pauseVideosOutsideFrame, { passive: true });
    window.addEventListener('resize', pauseVideosOutsideFrame);
}

document.addEventListener('visibilitychange', () => {
    if (document.hidden) {
        videos.forEach((video) => video.pause());
    }
});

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

document.querySelectorAll('[data-history-back]').forEach((link) => {
    link.addEventListener('click', (event) => {
        if (document.referrer
            && new URL(document.referrer).origin === window.location.origin
            && window.history.length > 1) {
            event.preventDefault();
            window.history.back();
        }
    });
});

const memberSearchInput = document.querySelector('[data-member-search-input]');

if (memberSearchInput) {
    const memberCards = [...document.querySelectorAll('[data-member-search]')];
    const resultCount = document.querySelector('[data-member-search-count]');
    const noResults = document.querySelector('[data-member-search-empty]');
    const normalizeSearchText = (value) => value
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLocaleLowerCase('fr');

    const updateMemberSearch = () => {
        const query = normalizeSearchText(memberSearchInput.value.trim());
        let visibleCount = 0;

        memberCards.forEach((card) => {
            const matches = normalizeSearchText(card.dataset.memberSearch || '').includes(query);
            card.hidden = !matches;
            visibleCount += matches ? 1 : 0;
        });

        resultCount.textContent = `${visibleCount} membre${visibleCount === 1 ? '' : 's'} trouvé${visibleCount === 1 ? '' : 's'}.`;
        noResults.hidden = visibleCount !== 0;
    };

    memberSearchInput.addEventListener('input', updateMemberSearch);
    updateMemberSearch();
}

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

const splashScreen = document.querySelector('[data-splash-screen]');
const splashSessionKey = 'benjamin-vision-129:splash-seen';

if (!splashScreen) {
    window.sessionStorage.setItem(splashSessionKey, 'true');
} else if (window.sessionStorage.getItem(splashSessionKey) === 'true') {
    splashScreen.remove();
} else {
    window.sessionStorage.setItem(splashSessionKey, 'true');
    splashScreen.classList.add('is-active');
    const countdownDisplay = splashScreen.querySelector('[data-splash-countdown]');
    const pageRegions = [
        ...document.querySelectorAll('body > header, body > footer, main > *:not([data-splash-screen])'),
    ];
    let secondsRemaining = 30;
    let isDismissing = false;
    let countdownInterval;
    let dismissTimeout;

    pageRegions.forEach((region) => {
        region.inert = true;
    });
    document.documentElement.classList.add('splash-open');
    document.body.classList.add('splash-open');

    const dismissSplash = () => {
        if (isDismissing) {
            return;
        }

        isDismissing = true;
        window.clearInterval(countdownInterval);
        window.clearTimeout(dismissTimeout);
        pageRegions.forEach((region) => {
            region.inert = false;
        });
        document.documentElement.classList.remove('splash-open');
        document.body.classList.remove('splash-open');
        splashScreen.classList.add('is-leaving');
        window.setTimeout(() => splashScreen.remove(), 600);
    };

    const enterButton = splashScreen.querySelector('[data-splash-enter]');
    splashScreen.addEventListener('click', dismissSplash);
    enterButton.addEventListener('click', (event) => {
        event.stopPropagation();
        dismissSplash();
    });
    splashScreen.addEventListener('keydown', (event) => {
        if (['Enter', ' ', 'Escape'].includes(event.key)) {
            event.preventDefault();
            dismissSplash();
        }
    });

    countdownInterval = window.setInterval(() => {
        secondsRemaining -= 1;
        countdownDisplay.textContent = String(secondsRemaining);

        if (secondsRemaining <= 0) {
            dismissSplash();
        }
    }, 1000);
    dismissTimeout = window.setTimeout(dismissSplash, 30_000);
    enterButton.focus({ preventScroll: true });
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

const uploadToVercelBlob = (upload, file, onProgress) => new Promise((resolve, reject) => {
    const request = new XMLHttpRequest();
    const requestId = `${upload.store_id}:${Date.now()}:${Math.random().toString(16).slice(2)}`;
    const url = `https://vercel.com/api/blob/?pathname=${encodeURIComponent(upload.pathname)}`;

    request.open('PUT', url);
    request.setRequestHeader('Authorization', `Bearer ${upload.client_token}`);
    request.setRequestHeader('x-vercel-blob-store-id', upload.store_id);
    request.setRequestHeader('x-api-version', '13');
    request.setRequestHeader('x-api-blob-request-id', requestId);
    request.setRequestHeader('x-api-blob-request-attempt', '0');
    request.setRequestHeader('x-vercel-blob-access', 'public');
    request.setRequestHeader('x-content-type', upload.content_type);

    request.upload.addEventListener('progress', (progress) => {
        if (progress.lengthComputable) {
            onProgress(Math.round((progress.loaded / progress.total) * 100));
        }
    });
    request.addEventListener('load', () => {
        let response;
        try {
            response = JSON.parse(request.responseText);
        } catch {
            reject(new Error('Vercel Blob a renvoyé une réponse invalide.'));
            return;
        }

        if (!response || typeof response !== 'object') {
            reject(new Error('Vercel Blob a renvoyé une réponse invalide.'));
            return;
        }

        if (request.status < 200 || request.status >= 300) {
            reject(new Error(response.error && response.error.message
                ? response.error.message
                : 'Échec de l’envoi vers Vercel Blob.'));
            return;
        }

        if (response.pathname !== upload.pathname) {
            reject(new Error('Le chemin du fichier reçu ne correspond pas à celui autorisé.'));
            return;
        }

        resolve(response);
    });
    request.addEventListener('error', () => reject(new Error('Connexion à Vercel Blob impossible.')));
    request.addEventListener('abort', () => reject(new Error('Envoi du fichier interrompu.')));
    request.send(file);
});

document.querySelectorAll('[data-profile-photo-upload]').forEach((form) => {
    const fileInput = form.querySelector('[data-profile-photo]');
    const status = form.querySelector('[data-profile-photo-upload-status]');
    const submitButton = form.querySelector('button[type="submit"]');
    const pathnameInput = form.querySelector('[name="uploaded_profile_photo_path"]');
    const nameInput = form.querySelector('[name="uploaded_profile_photo_name"]');
    const signatureInput = form.querySelector('[name="uploaded_profile_photo_signature"]');

    fileInput.addEventListener('change', () => {
        pathnameInput.value = '';
        nameInput.value = '';
        signatureInput.value = '';
        status.textContent = '';
    });

    form.addEventListener('submit', async (event) => {
        const file = fileInput.files[0];
        if (!file) {
            return;
        }

        event.preventDefault();
        if (file.size > 5 * 1024 * 1024) {
            status.textContent = 'La photo ne doit pas dépasser 5 Mo.';
            return;
        }

        submitButton.disabled = true;
        fileInput.disabled = true;
        status.textContent = 'Préparation de la photo…';

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
            const tokenResponse = await fetch(form.dataset.profilePhotoUploadTokenUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                credentials: 'same-origin',
                body: JSON.stringify({ name: file.name, size: file.size }),
            });
            const upload = await tokenResponse.json();

            if (tokenResponse.status === 503) {
                fileInput.disabled = false;
                status.textContent = 'Envoi de la photo via le formulaire…';
                HTMLFormElement.prototype.submit.call(form);
                return;
            }

            if (!tokenResponse.ok) {
                const validationMessage = Object.values(upload.errors || {}).flat()[0];
                throw new Error(validationMessage || upload.message || 'Impossible de préparer la photo.');
            }

            status.textContent = 'Envoi de la photo… 0 %';
            await uploadToVercelBlob(upload, file, (percent) => {
                status.textContent = `Envoi de la photo… ${percent} %`;
            });

            pathnameInput.value = upload.pathname;
            nameInput.value = upload.name;
            signatureInput.value = upload.signature;
            fileInput.value = '';
            fileInput.disabled = false;
            status.textContent = 'Photo envoyée. Enregistrement du profil…';
            HTMLFormElement.prototype.submit.call(form);
        } catch (error) {
            console.error(error);
            status.textContent = error.message || 'L’envoi de la photo a échoué. Réessayez.';
            submitButton.disabled = false;
            fileInput.disabled = false;
        }
    });
});

document.querySelectorAll('[data-publication-upload]').forEach((form) => {
    const mediaInput = form.querySelector('[data-publication-media]');
    const imageInput = form.querySelector('[data-publication-images]');
    const status = form.querySelector('[data-publication-upload-status]');
    const submitButton = form.querySelector('[data-publication-submit]');
    const uploadedImagesInput = form.querySelector('[name="uploaded_images"]');
    const uploadedMediaPathInput = form.querySelector('[name="uploaded_media_path"]');
    const uploadedMediaNameInput = form.querySelector('[name="uploaded_media_name"]');
    const uploadedMediaSignatureInput = form.querySelector('[name="uploaded_media_signature"]');

    const clearUploadedMedia = () => {
        uploadedMediaPathInput.value = '';
        uploadedMediaNameInput.value = '';
        uploadedMediaSignatureInput.value = '';
    };

    mediaInput.addEventListener('change', () => {
        clearUploadedMedia();
        status.textContent = '';
    });
    imageInput.addEventListener('change', () => {
        status.textContent = '';
    });

    form.addEventListener('submit', async (event) => {
        const mediaFile = mediaInput.files[0];
        const images = Array.from(imageInput.files);
        if (!mediaFile && !images.length) {
            return;
        }

        event.preventDefault();
        const oversizedFile = mediaFile && mediaFile.size > 50 * 1024 * 1024
            ? mediaFile
            : images.find((file) => file.size > 35 * 1024 * 1024);
        if (oversizedFile) {
            const limit = oversizedFile === mediaFile ? '50' : '35';
            status.textContent = `${oversizedFile.name} dépasse la limite de ${limit} Mo.`;
            return;
        }

        submitButton.disabled = true;
        mediaInput.disabled = true;
        imageInput.disabled = true;
        status.textContent = 'Préparation de l’envoi…';

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
            const uploadedImages = JSON.parse(uploadedImagesInput.value || '[]');

            const prepareUpload = async (file) => {
                const tokenResponse = await fetch(form.dataset.uploadTokenUrl, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({ name: file.name, size: file.size }),
                });
                const upload = await tokenResponse.json();

                if (!tokenResponse.ok) {
                    if (tokenResponse.status === 503) {
                        return null;
                    }

                    const validationMessage = Object.values(upload.errors || {}).flat()[0];
                    throw new Error(validationMessage || upload.message || 'Impossible de préparer une image.');
                }

                return upload;
            };
            const submitUsingFormUpload = () => {
                if (form.dataset.allowFormUploadFallback !== 'true'
                    || uploadedMediaPathInput.value
                    || uploadedImages.length) {
                    throw new Error('Le stockage direct est indisponible. Réessayez dans quelques instants.');
                }

                mediaInput.disabled = false;
                imageInput.disabled = false;
                status.textContent = 'Envoi des fichiers via le formulaire…';
                HTMLFormElement.prototype.submit.call(form);
            };

            if (mediaFile) {
                status.textContent = 'Préparation du média…';
                const upload = await prepareUpload(mediaFile);
                if (!upload) {
                    submitUsingFormUpload();
                    return;
                }

                await uploadToVercelBlob(upload, mediaFile, (percent) => {
                    status.textContent = `Envoi du média… ${percent} %`;
                });
                uploadedMediaPathInput.value = upload.pathname;
                uploadedMediaNameInput.value = upload.name;
                uploadedMediaSignatureInput.value = upload.signature;
                mediaInput.value = '';
            }

            for (let index = 0; index < images.length; index += 1) {
                const file = images[index];
                status.textContent = `Préparation de l’image ${index + 1}/${images.length}…`;
                const upload = await prepareUpload(file);
                if (!upload) {
                    if (index === 0) {
                        submitUsingFormUpload();
                        return;
                    }

                    throw new Error('Le stockage des images est temporairement indisponible. Réessayez.');
                }

                await uploadToVercelBlob(upload, file, (percent) => {
                    status.textContent = `Envoi de l’image ${index + 1}/${images.length}… ${percent} %`;
                });
                uploadedImages.push({
                    pathname: upload.pathname,
                    name: upload.name,
                    signature: upload.signature,
                });
            }

            uploadedImagesInput.value = JSON.stringify(uploadedImages);
            imageInput.value = '';
            mediaInput.disabled = false;
            imageInput.disabled = false;
            status.textContent = 'Fichiers envoyés. Enregistrement de la publication…';
            HTMLFormElement.prototype.submit.call(form);
        } catch (error) {
            console.error(error);
            status.textContent = error.message || 'L’envoi des images a échoué. Réessayez.';
            submitButton.disabled = false;
            mediaInput.disabled = false;
            imageInput.disabled = false;
        }
    });
});

document.querySelectorAll('[data-event-media-upload]').forEach((form) => {
    const fileInput = form.querySelector('input[type="file"][name="media"]');
    const status = form.querySelector('[data-event-media-upload-status]');
    const submitButton = form.querySelector('button[type="submit"]');
    const pathnameInput = form.querySelector('[name="uploaded_media_path"]');
    const nameInput = form.querySelector('[name="uploaded_media_name"]');
    const signatureInput = form.querySelector('[name="uploaded_media_signature"]');

    fileInput.addEventListener('change', () => {
        pathnameInput.value = '';
        nameInput.value = '';
        signatureInput.value = '';
        status.textContent = '';
    });

    form.addEventListener('submit', async (event) => {
        const file = fileInput.files[0];
        if (!file) {
            return;
        }

        event.preventDefault();
        if (file.size > 35 * 1024 * 1024) {
            status.textContent = 'Le fichier ne doit pas dépasser 35 Mo.';
            return;
        }

        submitButton.disabled = true;
        fileInput.disabled = true;
        status.textContent = 'Préparation de l’envoi…';

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
            const tokenResponse = await fetch(form.dataset.eventMediaUploadTokenUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                credentials: 'same-origin',
                body: JSON.stringify({ name: file.name, size: file.size }),
            });
            const upload = await tokenResponse.json();

            if (!tokenResponse.ok) {
                if (tokenResponse.status === 503 && form.dataset.allowFormUploadFallback === 'true') {
                    fileInput.disabled = false;
                    status.textContent = 'Envoi du fichier via le formulaire…';
                    HTMLFormElement.prototype.submit.call(form);
                    return;
                }

                const validationMessage = Object.values(upload.errors || {}).flat()[0];
                throw new Error(validationMessage || upload.message || 'Impossible de préparer le fichier.');
            }

            status.textContent = 'Envoi du fichier… 0 %';
            await uploadToVercelBlob(upload, file, (percent) => {
                status.textContent = `Envoi du fichier… ${percent} %`;
            });

            pathnameInput.value = upload.pathname;
            nameInput.value = upload.name;
            signatureInput.value = upload.signature;
            fileInput.value = '';
            status.textContent = 'Fichier envoyé. Enregistrement de l’événement…';
            HTMLFormElement.prototype.submit.call(form);
        } catch (error) {
            console.error(error);
            status.textContent = error.message || 'L’envoi du fichier a échoué. Réessayez.';
            submitButton.disabled = false;
            fileInput.disabled = false;
        }
    });
});

document.querySelectorAll('[data-event-phase-media-upload]').forEach((form) => {
    const fileInput = form.querySelector('[data-event-phase-media]');
    const status = form.querySelector('[data-event-phase-media-upload-status]');
    const submitButton = form.querySelector('button[type="submit"]');
    const uploadedMediaInput = form.querySelector('[name="uploaded_media"]');

    fileInput.addEventListener('change', () => {
        status.textContent = '';
    });

    form.addEventListener('submit', async (event) => {
        const files = Array.from(fileInput.files);
        if (!files.length) {
            return;
        }

        event.preventDefault();
        const oversizedFile = files.find((file) => file.size > 50 * 1024 * 1024);
        if (oversizedFile) {
            status.textContent = `${oversizedFile.name} dépasse la limite de 50 Mo.`;
            return;
        }

        submitButton.disabled = true;
        fileInput.disabled = true;
        status.textContent = 'Préparation des médias du suivi…';

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
            const uploadedMedia = JSON.parse(uploadedMediaInput.value || '[]');

            for (let index = 0; index < files.length; index += 1) {
                const file = files[index];
                status.textContent = `Préparation du fichier ${index + 1}/${files.length}…`;
                const tokenResponse = await fetch(form.dataset.eventPhaseMediaUploadTokenUrl, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({ name: file.name, size: file.size }),
                });
                const upload = await tokenResponse.json();

                if (!tokenResponse.ok) {
                    if (tokenResponse.status === 503
                        && form.dataset.allowFormUploadFallback === 'true'
                        && index === 0
                        && uploadedMedia.length === 0) {
                        fileInput.disabled = false;
                        status.textContent = 'Envoi des fichiers via le formulaire…';
                        HTMLFormElement.prototype.submit.call(form);
                        return;
                    }

                    const validationMessage = Object.values(upload.errors || {}).flat()[0];
                    throw new Error(validationMessage || upload.message || 'Impossible de préparer les médias du suivi.');
                }

                await uploadToVercelBlob(upload, file, (percent) => {
                    status.textContent = `Envoi du fichier ${index + 1}/${files.length}… ${percent} %`;
                });
                uploadedMedia.push({
                    pathname: upload.pathname,
                    name: upload.name,
                    signature: upload.signature,
                });
            }

            uploadedMediaInput.value = JSON.stringify(uploadedMedia);
            fileInput.value = '';
            fileInput.disabled = false;
            status.textContent = 'Médias envoyés. Enregistrement du suivi…';
            HTMLFormElement.prototype.submit.call(form);
        } catch (error) {
            console.error(error);
            status.textContent = error.message || 'L’envoi des médias du suivi a échoué. Réessayez.';
            submitButton.disabled = false;
            fileInput.disabled = false;
        }
    });
});
