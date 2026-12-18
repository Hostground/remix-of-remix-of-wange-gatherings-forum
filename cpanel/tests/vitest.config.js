import { defineConfig } from 'vitest/config';
export default defineConfig({ test: { environment: 'node', include: ['cpanel/tests/editor.test.js'] } });
