<script setup>
/** Examen del alumno en la versión web (formulario tipo Google Forms). */
import AppLayout from '@/Layouts/AppLayout.vue';
import ExamTaker from '@/Components/Classroom/ExamTaker.vue';

defineProps({ student: Object, children: Array, isGuardian: Boolean, exam: Object, attempt: Object, canAnswer: Boolean });
</script>

<template>
    <AppLayout :title="exam.title">
        <ExamTaker :exam="exam" :attempt="attempt" :can-answer="canAnswer" />
    </AppLayout>
</template>
