<x-filament-panels::page>
    <script src="{{ asset('js/gallery-studio.js') }}?v={{ filemtime(public_path('js/gallery-studio.js')) }}"></script>
    <link rel="stylesheet" href="{{ asset('css/gallery-studio.css') }}?v={{ filemtime(public_path('css/gallery-studio.css')) }}">
    <div wire:ignore class="gs" x-data="galleryStudio(@js($studio))"
        @beforeunload.window="if (dirty || busy) { $event.preventDefault(); $event.returnValue = true }">
        <fieldset :disabled="busy">
            <div class="gs-row">
                <strong x-text="visible.length+' из '+items.length+' на показ · '+bytes+' МБ'"></strong>
                <span x-text="dirty ? 'Не сохранено' : hasDraft ? 'Есть черновик' : 'Опубликовано'"></span>
                <button class="gs-end" x-show="hasDraft || dirty" @click="save('discard')">Отменить изменения</button>
                <button @click="save('draft')" :disabled="!dirty">Сохранить черновик</button>
                <button class="gs-main" @click="save('publish')" :disabled="!dirty && !hasDraft">Опубликовать</button>
            </div>
            <p role="status" x-text="message"></p>
            <p role="alert" x-text="error"></p>
            <div x-show="!preview">
                <input type="file" hidden x-ref="files" multiple accept="image/jpeg,image/png,image/webp,image/gif" @change="uploadFiles($event.target.files)">
                <button class="gs-upload" @click="$refs.files.click()" :data-over="dropping"
                    @dragover.prevent="dropping=true" @dragleave="dropping=false"
                    @drop.prevent="dropping=false;uploadFiles($event.dataTransfer.files)">
                    <b>＋ Загрузить фотографии</b>
                    <span>Выберите или перетащите один или несколько файлов · JPEG, PNG, GIF, WebP до 10 МБ каждый</span>
                </button>
            </div>
            <div class="gs-row">
                <button @click="preview=!preview" :aria-pressed="preview" x-text="preview?'Вернуться к редактированию':'Предпросмотр'"></button>
                <button x-show="!preview" @click="arrange()" :disabled="visible.length<2">Автокомпоновка</button>
                <button class="gs-end" @click="mode='desktop'" :aria-pressed="mode==='desktop'">Компьютер</button>
                <button @click="mode='tablet'" :aria-pressed="mode==='tablet'">Планшет</button>
                <button @click="mode='phone'" :aria-pressed="mode==='phone'">Телефон</button>
            </div>
            <p x-show="!preview">Нажмите на фото, чтобы изменить кадр и подпись. Перетащите карточки для изменения порядка.</p>
            <p x-show="preview && !visible.length">В этой версии нет видимых фото.</p>
            <div class="gs-grid" :data-mode="mode">
                <template x-for="(item,i) in items" :key="item.id">
                    <article x-show="!preview || (item.active && !item.remove)" :draggable="!preview"
                        @dragstart="dragging=i;$event.dataTransfer.setData('text/plain',String(i))"
                        @dragend="dragging=null" @dragover.prevent @drop.prevent="reorder(dragging,i);dragging=null"
                        :class="{'gs-muted':!item.active||item.remove}">
                        <button class="gs-photo" @click="preview ? $el.nextElementSibling.showModal() : edit(i)" :aria-label="'Фото '+(i+1)">
                            <img :src="item.src" :alt="item.alt.ru || item.alt.en || ''" draggable="false"
                                @load="sizes[item.id]=$el.naturalWidth/$el.naturalHeight" :style="style(item,mobile)">
                        </button>
                        <dialog @click="$el.close()" class="gs-viewer">
                            <img :src="item.src" :alt="item.alt.ru || ''"><p x-text="item.alt.ru || item.alt.en"></p>
                        </dialog>
                        <div x-show="!preview">
                            <div class="gs-row">
                                <b x-text="(i+1)+(item.remove?' · К удалению':!item.active?' · Скрыто':item.pending?' · Новое':'')"></b>
                                <button class="gs-end" :disabled="!i" @click="reorder(i,i-1)" aria-label="Раньше">←</button>
                                <button :disabled="i===items.length-1" @click="reorder(i,i+1)" aria-label="Позже">→</button>
                            </div>
                            <div class="gs-row">
                                <button @click="edit(i)">Кадр</button>
                                <button x-show="!item.remove" @click="item.active=!item.active;changed()" x-text="item.active?'Скрыть':'Показать'"></button>
                                <button @click="item.remove=!item.remove;changed()" x-text="item.remove?'Вернуть':'Удалить'"></button>
                            </div>
                        </div>
                    </article>
                </template>
            </div>
        </fieldset>
        <dialog x-ref="editor" class="gs-editor">
            <template x-if="photo">
                <div>
                    <div class="gs-row">
                        <strong x-text="'Фото '+(index+1)+' из '+items.length"></strong>
                        <button class="gs-end" @click="device='desktop'" :aria-pressed="device==='desktop'">Мозаика</button>
                        <button @click="device='mobile'" :aria-pressed="device==='mobile'">Телефон и планшет</button>
                        <button @click="$refs.editor.close()" aria-label="Закрыть">✕</button>
                    </div>
                    <div class="gs-split">
                        <div>
                            <div class="gs-box">
                                <img x-ref="source" :src="photo.src" alt="Весь кадр" draggable="false" @load="sizes[photo.id]=$el.naturalWidth/$el.naturalHeight">
                                <div class="gs-frame" @pointerdown.prevent="start($event)" @pointermove="move($event)"
                                    @lostpointercapture="drag=null" @pointerup="drag=null" @pointercancel="drag=null"
                                    :style="{width:w*100+'%',height:h*100+'%',left:frame.x*(1-w)+'%',top:frame.y*(1-h)+'%'}"></div>
                            </div>
                            <div class="gs-row" x-show="device==='desktop'">
                                <template x-for="preset in [[null,'Оригинал'],[1,'1:1'],[4/3,'4:3'],[3/4,'3:4'],[16/9,'16:9']]">
                                    <button :aria-pressed="frame.ratio===preset[0]" @click="update({ratio:preset[0],zoom:1})" x-text="preset[1]"></button>
                                </template>
                            </div>
                            <label x-show="device==='desktop'">Свободные пропорции
                                <input type="range" min="0.25" max="4" step="0.01" :value="ratio" @input="update({ratio:+$el.value})">
                            </label>
                            <p x-show="device==='mobile'">Кадр 4:5. Пока вы его не меняли, используем фокус и масштаб мозаики.</p>
                            <label>Масштаб <span x-text="Math.round(frame.zoom*100)+'%'"></span>
                                <input type="range" min="1" max="4" step=".01" :value="frame.zoom" @input="update({zoom:+$el.value})">
                            </label>
                            <label x-show="w<1">По горизонтали<input type="range" :value="frame.x" @input="update({x:+$el.value})"></label>
                            <label x-show="h<1">По вертикали<input type="range" :value="frame.y" @input="update({y:+$el.value})"></label>
                            <div class="gs-row">
                                <button @click="if(photo.crops){delete photo.crops[device];if(!Object.keys(photo.crops).length)photo.crops=null}">Сбросить кадр</button>
                                <button x-show="photo.original" @click="$wire.downloadOriginal(photo.id)">Скачать оригинал</button>
                            </div>
                        </div>
                        <div>
                            <div class="gs-preview" :style="{maxWidth:Math.min(300,ratio*300)+'px'}">
                                <img :src="photo.src" :style="style(photo,device==='mobile')" alt="Предпросмотр">
                            </div>
                            <label>Альбом на сайте
                            <select style="display:block;width:100%;padding:.55rem;border:1px solid #94a3b8;border-radius:.65rem;color:inherit;background:inherit" x-model="photo.category">
                                <option value="general">Только общая галерея</option>
                                <option value="pool">Бассейн</option>
                                <option value="grounds">Территория</option>
                                <option value="beach">Пляж и море</option>
                            </select>
                            </label>
                            <label>Подпись · RU<input type="text" x-model="photo.alt.ru" maxlength="150"></label>
                            <label>Подпись · EN<input type="text" x-model="photo.alt.en" maxlength="150"></label>
                        </div>
                    </div>
                    <div class="gs-row">
                        <button @click="finish(false,true)">Пропустить</button>
                        <button class="gs-end" @click="finish(true,false)">Применить</button>
                        <button class="gs-main" x-show="index+1<items.length" @click="finish(true,true)">Применить и далее →</button>
                    </div>
                    <p>После редактирования сохраните черновик или опубликуйте галерею.</p>
                </div>
            </template>
        </dialog>
    </div>
</x-filament-panels::page>
