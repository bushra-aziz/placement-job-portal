<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DangerButton from '@/Components/DangerButton.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, router, useForm } from '@inertiajs/vue3';

const props = defineProps({
    profile: Object,
    skills: Array,
    educationLevels: Array,
});

const form = useForm({
    headline: props.profile?.headline ?? '',
    summary: props.profile?.summary ?? '',
    city: props.profile?.city ?? '',
    experience_years: props.profile?.experience_years ?? 0,
    education_level: props.profile?.education_level ?? '',
    is_public: props.profile?.is_public ?? true,
    skills: (props.profile?.skills ?? []).map((s) => ({ id: s.id, proficiency: s.pivot.proficiency })),
});

const hasSkill = (id) => form.skills.some((s) => s.id === id);
const toggleSkill = (id) => {
    form.skills = hasSkill(id) ? form.skills.filter((s) => s.id !== id) : [...form.skills, { id, proficiency: 3 }];
};
const skillName = (id) => props.skills.find((s) => s.id === id)?.name;

const submit = () =>
    form
        .transform((data) => ({ ...data, education_level: data.education_level || null }))
        .put(route('candidate.profile.update'), { preserveScroll: true });

const destroy = () => {
    if (confirm('Delete your candidate profile?')) {
        router.delete(route('candidate.profile.destroy'));
    }
};
</script>

<template>
    <Head title="Candidate Profile" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                {{ profile ? 'Edit' : 'Create' }} Candidate Profile
            </h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-3xl space-y-6 sm:px-6 lg:px-8">
                <form class="space-y-5 bg-white p-6 shadow sm:rounded-lg" @submit.prevent="submit">
                    <div>
                        <InputLabel for="headline" value="Headline" />
                        <TextInput id="headline" v-model="form.headline" class="mt-1 block w-full" required />
                        <InputError class="mt-2" :message="form.errors.headline" />
                    </div>

                    <div>
                        <InputLabel for="summary" value="Summary" />
                        <textarea id="summary" v-model="form.summary" rows="4" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" />
                        <InputError class="mt-2" :message="form.errors.summary" />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-3">
                        <div>
                            <InputLabel for="city" value="City" />
                            <TextInput id="city" v-model="form.city" class="mt-1 block w-full" />
                            <InputError class="mt-2" :message="form.errors.city" />
                        </div>
                        <div>
                            <InputLabel for="experience_years" value="Experience (years)" />
                            <TextInput id="experience_years" v-model.number="form.experience_years" type="number" min="0" max="60" class="mt-1 block w-full" />
                            <InputError class="mt-2" :message="form.errors.experience_years" />
                        </div>
                        <div>
                            <InputLabel for="education_level" value="Education" />
                            <select id="education_level" v-model="form.education_level" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                                <option value="">Not specified</option>
                                <option v-for="level in educationLevels" :key="level" :value="level">{{ level }}</option>
                            </select>
                            <InputError class="mt-2" :message="form.errors.education_level" />
                        </div>
                    </div>

                    <div>
                        <InputLabel value="Skills" />
                        <div class="mt-2 flex flex-wrap gap-2">
                            <button
                                v-for="skill in skills"
                                :key="skill.id"
                                type="button"
                                class="rounded-full border px-3 py-1 text-sm"
                                :class="hasSkill(skill.id) ? 'border-indigo-600 bg-indigo-50 text-indigo-700' : 'border-gray-300 text-gray-600'"
                                @click="toggleSkill(skill.id)"
                            >
                                {{ skill.name }}
                            </button>
                        </div>
                        <div v-if="form.skills.length" class="mt-3 space-y-2">
                            <div v-for="s in form.skills" :key="s.id" class="flex items-center gap-3 text-sm">
                                <span class="w-40">{{ skillName(s.id) }}</span>
                                <input v-model.number="s.proficiency" type="range" min="1" max="5" />
                                <span>{{ s.proficiency }}/5</span>
                            </div>
                        </div>
                        <InputError class="mt-2" :message="form.errors.skills" />
                    </div>

                    <label class="flex items-center gap-2 text-sm text-gray-700">
                        <input v-model="form.is_public" type="checkbox" class="rounded border-gray-300" />
                        Make my profile visible to employers
                    </label>

                    <div class="flex items-center gap-4">
                        <PrimaryButton :disabled="form.processing">Save profile</PrimaryButton>
                        <span v-if="form.recentlySuccessful" class="text-sm text-gray-600">Saved.</span>
                    </div>
                </form>

                <div v-if="profile" class="bg-white p-6 shadow sm:rounded-lg">
                    <DangerButton @click="destroy">Delete candidate profile</DangerButton>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
