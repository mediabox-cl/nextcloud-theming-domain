<!--
  - SPDX-FileCopyrightText: 2026 Domain Theming contributors
  - SPDX-License-Identifier: AGPL-3.0-or-later
-->

<script setup lang="ts">
import axios from '@nextcloud/axios'
import { loadState } from '@nextcloud/initial-state'
import { n, t } from '@nextcloud/l10n'
import { generateOcsUrl, generateUrl } from '@nextcloud/router'
import { computed, ref } from 'vue'
import NcCheckboxRadioSwitch from '@nextcloud/vue/components/NcCheckboxRadioSwitch'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import NcRadioGroup from '@nextcloud/vue/components/NcRadioGroup'
import NcSelect from '@nextcloud/vue/components/NcSelect'
import NcSettingsSection from '@nextcloud/vue/components/NcSettingsSection'

interface DomainSettings {
	domain: string
	mode: string
	images: string[]
	guestImage: string
	interval: number
}

const { enabled, images, domains: initialDomains } = loadState<{
	enabled: boolean
	images: { name: string, url: string }[]
	domains: DomainSettings[]
}>('theming_domain', 'wallpapers')

const domains = ref(initialDomains)
const current = ref(domains.value[0])
const status = ref<'' | 'saving' | 'saved' | 'error'>('')

const presets = [
	{ value: 15, label: t('theming_domain', 'Every 15 seconds') },
	{ value: 30, label: t('theming_domain', 'Every 30 seconds') },
	{ value: 60, label: t('theming_domain', 'Every minute') },
	{ value: 300, label: t('theming_domain', 'Every 5 minutes') },
	{ value: 1800, label: t('theming_domain', 'Every 30 minutes') },
	{ value: 3600, label: t('theming_domain', 'Every hour') },
	{ value: 10800, label: t('theming_domain', 'Every 3 hours') },
	{ value: 86400, label: t('theming_domain', 'Every day') },
]

const intervals = computed(() => {
	const seconds = current.value?.interval
	// Other intervals can be set with the API
	return seconds === undefined || presets.some(({ value }) => value === seconds)
		? presets
		: [...presets, { value: seconds, label: n('theming_domain', 'Every %n second', 'Every %n seconds', seconds) }]
})

const guestImages = [
	{ value: '', label: t('theming_domain', 'Same as for users'), url: '' },
	...images.map(({ name, url }, index) => ({ value: name, label: imageLabel(index), url })),
]

/**
 * The file names are random, so number the images instead
 *
 * @param index Index of the image
 */
function imageLabel(index: number) {
	return t('theming_domain', 'Wallpaper {number}', { number: index + 1 })
}

let queue = Promise.resolve()

/**
 * Save the settings of the current domain, after any request that is still running
 */
function save() {
	const settings = { ...current.value! }
	status.value = 'saving'
	queue = queue.then(async () => {
		try {
			await axios.put(generateOcsUrl('apps/theming_domain/api/v1/wallpapers'), settings)
			status.value = 'saved'
		} catch {
			status.value = 'error'
		}
	})
}

/**
 * Change settings of the current domain
 *
 * @param change The settings to change
 */
function update(change: Partial<DomainSettings>) {
	Object.assign(current.value!, change)
	save()
}

/**
 * Add an image to the rotation or remove it
 *
 * @param name File name of the image
 * @param selected Whether to add the image
 */
function toggleImage(name: string, selected: boolean) {
	const others = current.value!.images.filter((image) => image !== name)
	update({ images: selected ? [...others, name] : others })
}

/**
 * Show another domain
 *
 * @param domain The domain
 */
function selectDomain(domain: DomainSettings) {
	current.value = domain
	status.value = ''
}
</script>

<template>
	<NcSettingsSection
		:name="t('theming_domain', 'Wallpapers per domain')"
		:description="t('theming_domain', 'Choose which wallpapers of the Rotating Wallpapers app are shown on each domain.')">
		<NcNoteCard v-if="!enabled" type="info">
			{{ t('theming_domain', 'Install and enable the Rotating Wallpapers app to use wallpapers per domain.') }}
		</NcNoteCard>
		<template v-else-if="current">
			<NcSelect
				:modelValue="current"
				class="field"
				:options="domains"
				label="domain"
				:clearable="false"
				:inputLabel="t('theming_domain', 'Domain')"
				@update:modelValue="selectDomain" />

			<NcRadioGroup
				class="field"
				:modelValue="current.mode"
				:label="t('theming_domain', 'Wallpapers')"
				@update:modelValue="(mode: unknown) => update({ mode: String(mode) })">
				<NcCheckboxRadioSwitch type="radio" value="global">
					{{ t('theming_domain', 'Use the settings of Rotating Wallpapers') }}
				</NcCheckboxRadioSwitch>
				<NcCheckboxRadioSwitch type="radio" value="selection">
					{{ t('theming_domain', 'Use a selection for this domain') }}
				</NcCheckboxRadioSwitch>
				<NcCheckboxRadioSwitch type="radio" value="none">
					{{ t('theming_domain', 'No wallpapers, use the background of the theme') }}
				</NcCheckboxRadioSwitch>
			</NcRadioGroup>

			<template v-if="current.mode === 'selection'">
				<NcNoteCard v-if="images.length === 0" type="info">
					{{ t('theming_domain', 'There are no wallpapers yet.') }}
					<a :href="generateUrl('/settings/admin/rotatingwallpapers')">{{ t('theming_domain', 'Upload wallpapers') }}</a>
				</NcNoteCard>
				<template v-else>
					<fieldset class="field">
						<legend>{{ t('theming_domain', 'Wallpapers to rotate') }}</legend>
						<ul class="images">
							<li v-for="(image, index) in images" :key="image.name">
								<NcCheckboxRadioSwitch
									:modelValue="current.images.includes(image.name)"
									@update:modelValue="(selected: unknown) => toggleImage(image.name, Boolean(selected))">
									{{ imageLabel(index) }}
								</NcCheckboxRadioSwitch>
								<img :src="image.url" alt="" loading="lazy">
							</li>
						</ul>
					</fieldset>
					<NcNoteCard v-if="current.images.length === 0" type="warning">
						{{ t('theming_domain', 'Select at least one wallpaper. Until then this domain uses the settings of Rotating Wallpapers.') }}
					</NcNoteCard>
					<NcSelect
						class="field"
						:modelValue="intervals.find(({ value }) => value === current!.interval)"
						:options="intervals"
						:clearable="false"
						:searchable="false"
						:inputLabel="t('theming_domain', 'Change the wallpaper')"
						@update:modelValue="({ value }) => update({ interval: value })" />
					<NcSelect
						class="field"
						:modelValue="guestImages.find(({ value }) => value === current!.guestImage) ?? guestImages[0]"
						:options="guestImages"
						:clearable="false"
						:inputLabel="t('theming_domain', 'Wallpaper for guests and the login page')"
						@update:modelValue="({ value }) => update({ guestImage: value })" />
				</template>
			</template>

			<NcNoteCard v-if="status === 'error'" type="error">
				{{ t('theming_domain', 'Could not save the wallpapers.') }}
			</NcNoteCard>
			<p class="status" role="status">
				<template v-if="status === 'saving'">
					{{ t('theming_domain', 'Saving …') }}
				</template>
				<template v-else-if="status === 'saved'">
					{{ t('theming_domain', 'Saved') }}
				</template>
			</p>
		</template>
	</NcSettingsSection>
</template>

<style scoped>
.field {
	margin-block-end: calc(4 * var(--default-grid-baseline));
	max-width: 900px;
}

.field.v-select {
	display: block;
	/* Nextcloud sets another margin */
	margin-block-end: calc(4 * var(--default-grid-baseline)) !important;
	max-width: 400px;
}

.images {
	display: flex;
	flex-wrap: wrap;
	gap: calc(2 * var(--default-grid-baseline));
}

.images img {
	display: block;
	width: 180px;
	height: 100px;
	object-fit: cover;
	border-radius: var(--border-radius-element);
}

.status {
	min-height: var(--default-line-height);
	color: var(--color-text-maxcontrast);
}
</style>
