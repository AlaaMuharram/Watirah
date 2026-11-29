<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

<script src="https://cdn.tailwindcss.com"></script>
<script>
    tailwind.config = {
        theme: {
            extend: {
                fontFamily: {
                    sans: ['Tajawal', 'sans-serif'],
                },
                colors: {
                    brand: {
                        50: '#E2F0FC',
                        100: '#D5E9F8',
                        200: '#B9D9EF',
                        300: '#91C1E0',
                        400: '#68A5CC',
                        500: '#4585B1',
                        600: '#30699E',
                        700: '#285A86',
                        800: '#214B70',
                        900: '#193B59',
                    },
                    indigo: {
                        50: '#EFF7F8',
                        100: '#DCEFF0',
                        200: '#BFE0E3',
                        300: '#98C9CE',
                        400: '#72B0B9',
                        500: '#5B9FAA',
                        600: '#4A99A5',
                        700: '#3D838F',
                        800: '#326D78',
                        900: '#285963',
                    },
                    slate: {
                        50: '#F3F6F9',
                        100: '#EEF2F6',
                        200: '#DFE6ED',
                        300: '#CBD5DF',
                        400: '#94A3B8',
                        500: '#64748B',
                        600: '#475569',
                        700: '#334155',
                        800: '#1E293B',
                        900: '#0F172A',
                        950: '#020617',
                    },
                },
            },
        },
    };
</script>

<style>
    body,
    button,
    input,
    select,
    textarea {
        font-family: 'Tajawal', sans-serif;
    }

    body {
        background-color: #F3F6F9;
        color: #1E293B;
        line-height: 1.55;
    }

    .font-bold {
        font-weight: 600;
    }

    h1.font-black,
    h2.font-black {
        font-weight: 700;
    }

    h3.font-black {
        font-weight: 800;
    }

    ::-webkit-scrollbar {
        width: 6px;
        height: 6px;
    }

    ::-webkit-scrollbar-track {
        background: #EEF2F6;
    }

    ::-webkit-scrollbar-thumb {
        background: #CBD5DF;
        border-radius: 4px;
    }

    ::-webkit-scrollbar-thumb:hover {
        background: #94A3B8;
    }
</style>
