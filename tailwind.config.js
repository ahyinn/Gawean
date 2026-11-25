/** Tailwind v3 untuk tampilan Gawean. Dikompilasi ke public/css/gawean.css (lihat README, bagian "Mengubah tampilan"). */
module.exports = {
    content: [
        './resources/views/**/*.blade.php',
        './public/js/**/*.js',
        './app/**/*.php',
    ],
    theme: {
        extend: {
            colors: {
                // Palet "Fresh Greens" (Coolors) + netral "Silent Waters"
                g100: '#D8F3DC', g200: '#B7E4C7', g300: '#95D5B2', g400: '#74C69D', g500: '#52B788',
                g600: '#40916C', g700: '#2D6A4F', g800: '#1B4332', g900: '#081C15',
                ink: '#253237',    // teks utama
                mute: '#5C6B73',   // teks sekunder
                line: '#C2DFE3',   // border
                mist: '#E0FBFC',   // latar netral
                star: '#E9A23B',   // bintang rating
                bad: { DEFAULT: '#B42318', soft: '#FDECEA' },
                warn: { DEFAULT: '#8A4B08', soft: '#FDF1DC' },
            },
            fontFamily: {
                head: ['"Plus Jakarta Sans"', 'Inter', 'system-ui', 'sans-serif'],
                body: ['Inter', 'system-ui', 'sans-serif'],
            },
            boxShadow: {
                card: '0 4px 12px rgba(37,50,55,.05)',
                lift: '0 8px 24px rgba(37,50,55,.10)',
                pop: '0 16px 40px rgba(37,50,55,.16)',
            },
        },
    },
    plugins: [],
};
