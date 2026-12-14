<div>
    @php
        $roomPhotos = $roomPhotos ?? false;
        $files = $this->data[$roomPhotos ? 'images' : 'hero_images'] ?? [];
        $modes = $roomPhotos ? ['desktop' => 'Desktop', 'mobile' => 'Phone and tablet'] : ['desktop' => 'Desktop', 'tablet' => 'Tablet', 'mobile' => 'Phone'];
    @endphp
    @if ($roomPhotos && $files)
        <p>{{ __('The desktop frame adapts to screen size. The room viewer always shows the entire photo.') }}</p>
    @endif
    @foreach ($files as $key => $file)
        @php
            $statePath = ($roomPhotos ? 'data.image_crops.' : 'heroCrops.').$key;
            $frames = $roomPhotos
                ? ($this->data['image_crops'][$key] ?? (is_string($file) ? ($this->data['image_crops'][hash('sha256', $file)] ?? []) : []))
                : ($this->heroCrops[$key] ?? []);
            $source = $file instanceof \Livewire\Features\SupportFileUploads\TemporaryUploadedFile
                ? ($file->isPreviewable() ? $file->temporaryUrl() : null)
                : (is_string($file) ? (str_starts_with($file, 'http') ? $file : \App\Services\HotelMedia::url($file)) : null);
        @endphp
        @continue(!$source)
        <details wire:key="hero-editor-{{ $key }}" style="margin-top:12px"
            x-data="{
                mode: 'desktop',
                frames: { ...@js($frames) },
                ratio: 0,
                drag: null,
                get aspect() { return {{ $roomPhotos ? '{desktop:4/3,mobile:16/9}' : '{desktop:16/5,tablet:12/5,mobile:16/10}' }}[this.mode] },
                get frame() { return this.frames[this.mode] ?? {x: 50, y: this.mode === 'desktop' ? {{ $roomPhotos ? 50 : 32 }} : 50, zoom: 1} },
                get w() { return Math.min(1, this.aspect / this.ratio) / this.frame.zoom },
                get h() { return Math.min(1, this.ratio / this.aspect) / this.frame.zoom },
                update(patch) {
                    this.frames[this.mode] = {...this.frame, ...patch};
                    this.$wire.$set(@js($statePath), {...this.frames}, false);
                },
                start(e) {
                    e.currentTarget.setPointerCapture(e.pointerId);
                    this.drag = {left:e.clientX, top:e.clientY, x:this.frame.x, y:this.frame.y};
                },
                move(e) {
                    if (!this.drag) return;
                    const box = this.$refs.photo.getBoundingClientRect();
                    const shift = (value, delta, space) => space > 0.1
                        ? Math.max(0, Math.min(100, value + delta * 100 / space)) : value;
                    this.update({
                        x: shift(this.drag.x, e.clientX-this.drag.left, box.width*(1-this.w)),
                        y: shift(this.drag.y, e.clientY-this.drag.top, box.height*(1-this.h))
                    });
                }
            }">
            <summary style="cursor:pointer;font-weight:600;display:flex;align-items:center;gap:12px">
                <img src="{{ $source }}" alt="" style="width:76px;height:44px;object-fit:cover;border-radius:6px">
                {{ __($roomPhotos ? 'Adjust room preview' : 'Adjust panorama') }} · {{ $loop->iteration }} ▾
            </summary>
            <div style="display:flex;gap:12px;flex-wrap:wrap;margin:16px 0">
                @foreach ($modes as $mode => $label)
                    <button type="button" @click="mode = '{{ $mode }}'" :aria-pressed="mode === '{{ $mode }}'"
                        style="padding:6px 12px;border-radius:8px;cursor:pointer"
                        :style="mode === '{{ $mode }}' ? 'background:#156c68;color:white' : 'border:1px solid currentColor'">{{ __($label) }}</button>
                @endforeach
            </div>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,260px),1fr));gap:18px">
                <div>
                    <div style="position:relative;overflow:hidden;border-radius:10px">
                        <img x-ref="photo" src="{{ $source }}" alt="{{ __('Original photo') }}"
                            style="display:block;width:100%" draggable="false"
                            x-init="if ($el.naturalWidth) ratio = $el.naturalWidth / $el.naturalHeight"
                            @load="ratio = $el.naturalWidth / $el.naturalHeight">
                        <div x-show="ratio" @pointerdown.prevent="start($event)" @pointermove="move($event)"
                            @lostpointercapture="drag = null" @pointerup="drag = null" @pointercancel="drag = null"
                            style="position:absolute;border:2px solid white;box-shadow:0 0 0 100vmax #04182399;cursor:move;touch-action:none"
                            :style="{width:w*100+'%',height:h*100+'%',left:frame.x*(1-w)+'%',top:frame.y*(1-h)+'%'}"></div>
                    </div>
                    <p style="font-size:13px;margin:6px 0">{{ __('Drag the frame over the photo or use the sliders.') }}</p>
                </div>
                <div>
                    <div style="overflow:hidden;border-radius:10px" :style="{aspectRatio:aspect}">
                        <img src="{{ $source }}" alt="{{ __('Panorama preview') }}" style="width:100%;height:100%;object-fit:cover"
                            :style="{objectPosition:frame.x+'% '+frame.y+'%',transformOrigin:frame.x+'% '+frame.y+'%',transform:'scale('+frame.zoom+')'}">
                    </div>
                    <div style="display:grid;gap:10px;margin-top:12px">
                        <label>{{ __('Frame height') }} <span x-text="Math.round(h*100)+'%'"></span>
                            <input style="width:100%" type="range" min="25" max="100" step="0.5" :value="100/frame.zoom" @input="update({zoom:100/Number($event.target.value)})">
                        </label>
                        <label x-show="h < 1">{{ __('Vertical position') }}
                            <input style="width:100%" type="range" min="0" max="100" :value="frame.y" @input="update({y:Number($event.target.value)})">
                        </label>
                        <label x-show="w < 1">{{ __('Horizontal position') }}
                            <input style="width:100%" type="range" min="0" max="100" :value="frame.x" @input="update({x:Number($event.target.value)})">
                        </label>
                        <button type="button" style="cursor:pointer;text-decoration:underline" @click="delete frames[mode]; $wire.$set(@js($statePath), {...frames}, false)">{{ __('Reset frame') }}</button>
                    </div>
                </div>
            </div>
        </details>
    @endforeach
</div>
