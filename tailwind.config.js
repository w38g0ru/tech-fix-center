module.exports = {
  content: ['./app/Views/**/*.php', './app/Config/MenuConfig.php'],
  theme: {
    extend: {
      colors: {
        primary: {
          50: '#eff6ff', 100: '#dbeafe', 400: '#60a5fa', 500: '#3b82f6',
          600: '#2563eb', 700: '#1d4ed8', 900: '#1e3a8a'
        }
      }
    }
  }
};
