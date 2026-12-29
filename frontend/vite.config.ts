import {defineConfig} from 'vite'
export default defineConfig({base:'./',server:{proxy:{'/api.php':'http://127.0.0.1:8080'}}})
