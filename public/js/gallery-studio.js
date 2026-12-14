window.galleryStudio = function (studio) {
    const clone = (value) => JSON.parse(JSON.stringify(value));
    return {
        ...studio,
        sizes: {},
        busy: false,
        dirty: false,
        message: '',
        error: '',
        mode: 'desktop',
        preview: false,
        dragging: null,
        index: 0,
        photo: null,
        drag: null,
        device: 'desktop',
        dropping: false,
        get hasDraft() {
            return this.items.some((i) => i.changed);
        },
        get visible() {
            return this.items.filter((i) => i.active && !i.remove);
        },
        get bytes() {
            return (
                this.items.reduce((n, i) => n + i.bytes, 0) / 1048576
            ).toFixed(1);
        },
        get mobile() {
            return this.mode !== 'desktop';
        },
        get frame() {
            return (
                this.photo?.crops?.[this.device] ??
                this.photo?.crops?.desktop ?? {
                    x: 50,
                    y: 50,
                    zoom: 1,
                    ratio: null,
                }
            );
        },
        get natural() {
            return this.sizes[this.photo?.id] || 1;
        },
        get ratio() {
            return this.device === 'mobile'
                ? 0.8
                : this.frame.ratio || this.natural;
        },
        get w() {
            return Math.min(1, this.ratio / this.natural) / this.frame.zoom;
        },
        get h() {
            return Math.min(1, this.natural / this.ratio) / this.frame.zoom;
        },
        style(item, mobile) {
            const frame = (mobile && item.crops?.mobile) || item.crops?.desktop;
            const focus = frame ? frame.x + '% ' + frame.y + '%' : '50% 50%';
            return {
                aspectRatio: mobile ? '4/5' : frame?.ratio || 'auto',
                objectPosition: focus,
                transformOrigin: focus,
                transform: 'scale(' + (frame?.zoom || 1) + ')',
            };
        },
        update(patch) {
            this.photo.crops ||= {};
            this.photo.crops[this.device] = { ...this.frame, ...patch };
        },
        start(e) {
            e.currentTarget.setPointerCapture(e.pointerId);
            this.drag = {
                left: e.clientX,
                top: e.clientY,
                x: this.frame.x,
                y: this.frame.y,
            };
        },
        move(e) {
            if (!this.drag) return;
            const box = this.$refs.source.getBoundingClientRect();
            const shift = (v, delta, space) =>
                space > 0.1
                    ? Math.max(0, Math.min(100, v + (delta * 100) / space))
                    : v;
            this.update({
                x: shift(
                    this.drag.x,
                    e.clientX - this.drag.left,
                    box.width * (1 - this.w),
                ),
                y: shift(
                    this.drag.y,
                    e.clientY - this.drag.top,
                    box.height * (1 - this.h),
                ),
            });
        },
        edit(index) {
            this.index = index;
            this.photo = clone(this.items[index]);
            this.device = this.mobile ? 'mobile' : 'desktop';
            if (!this.$refs.editor.open) this.$refs.editor.showModal();
        },
        finish(apply, next) {
            if (apply) {
                this.items[this.index] = clone(this.photo);
                this.changed();
            }
            if (next && this.index + 1 < this.items.length)
                this.edit(this.index + 1);
            else this.$refs.editor.close();
        },
        changed() {
            this.dirty = true;
            this.message = '';
        },
        reorder(from, to) {
            if (
                from === null ||
                to < 0 ||
                to >= this.items.length ||
                from === to
            )
                return;
            this.items.splice(to, 0, this.items.splice(from, 1)[0]);
            this.changed();
        },
        arrange() {
            const ordered = [...this.visible].sort(
                (a, b) => this.aspect(a) - this.aspect(b),
            );
            const sequence = [];
            while (ordered.length)
                sequence.push(
                    sequence.length % 2 ? ordered.pop() : ordered.shift(),
                );
            this.items = this.items.map((i) =>
                i.active && !i.remove ? sequence.shift() : i,
            );
            this.changed();
        },
        aspect(i) {
            return i.crops?.desktop?.ratio || this.sizes[i.id] || 1;
        },
        async uploadFiles(files) {
            if (this.busy || !files.length) return;
            this.error = '';
            this.busy = true;
            const batch = Array.from(files);
            this.$refs.files.value = '';
            const first = this.items.length;
            try {
                for (const [n, file] of batch.entries()) {
                    this.message =
                        'Загрузка ' + (n + 1) + ' из ' + batch.length;
                    if (
                        file.size > 10485760 ||
                        ![
                            'image/jpeg',
                            'image/webp',
                            'image/png',
                            'image/gif',
                        ].includes(file.type)
                    ) {
                        this.error +=
                            ' Пропущен ' +
                            file.name +
                            ' (проверьте размер и формат).';
                        continue;
                    }
                    await new Promise((resolve, reject) =>
                        this.$wire.upload('upload', file, resolve, () =>
                            reject(new Error('Ошибка загрузки ' + file.name)),
                        ),
                    );
                    const result = await this.$wire.addPhoto(this.revision);
                    if (!result || result.error)
                        throw new Error(
                            result?.error || 'Ошибка обработки фото',
                        );
                    this.revision = result.revision;
                    this.items.push(result.item);
                }
            } catch (e) {
                this.error += ' ' + (e?.message || 'Загрузка прервалась.');
            } finally {
                this.busy = false;
                this.message =
                    'Добавлено в черновик: ' + (this.items.length - first);
                if (this.items.length > first) this.edit(first);
            }
        },
        async save(action) {
            if (this.busy) return;
            if (
                action === 'discard' &&
                !confirm(
                    'Отменить все изменения и удалить новые фотографии из черновика?',
                )
            )
                return;
            const removed = this.items.filter((i) => i.remove).length;
            if (
                action === 'publish' &&
                !confirm(
                    'Обновить галерею на сайте? Фото для показа: ' +
                        this.visible.length +
                        (removed
                            ? ' · Будут удалены навсегда: ' + removed
                            : ''),
                )
            )
                return;
            this.busy = true;
            this.error = '';
            this.message = 'Сохранение…';
            try {
                const rows = this.items.map(
                    ({ id, active, alt, crops, remove, category }) => ({
                        id,
                        category,
                        active,
                        alt,
                        crops,
                        remove,
                    }),
                );
                const result = await this.$wire.saveGallery(
                    clone(rows),
                    this.revision,
                    action,
                );
                if (!result || result.error)
                    throw new Error(
                        result?.error || 'Не удалось сохранить изменения',
                    );
                this.items = result.items;
                this.revision = result.revision;
                this.dirty = false;
                this.message = {
                    draft: 'Черновик сохранён',
                    publish: 'Галерея опубликована',
                    discard: 'Изменения отменены',
                }[action];
            } catch (e) {
                this.error = e?.message || 'Ошибка сохранения';
                this.message = '';
            } finally {
                this.busy = false;
            }
        },
    };
};
