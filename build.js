const fs = require('fs');
const path = require('path');
const archiver = require('archiver');

// Configuration
const PLUGIN_SLUG = 'sl2';
const SOURCE_DIR = __dirname;
const DIST_DIR = path.join(__dirname, 'dist');

// Files and directories to exclude from the build
const EXCLUDE_PATTERNS = [
    'node_modules',
    'dist',
    '.git',
    '.gitignore',
    '.DS_Store',
    '*.bak',
    'build.js',
    'package.json',
    'package-lock.json',
    '.vscode',
    '.idea',
    '*.log'
];

/**
 * Get plugin version from sl2.php header
 */
function getPluginVersion() {
    const mainFile = path.join(SOURCE_DIR, 'sl2.php');
    const content = fs.readFileSync(mainFile, 'utf8');
    const versionMatch = content.match(/\* Version:\s*([0-9.]+)/);

    if (versionMatch && versionMatch[1]) {
        return versionMatch[1];
    }

    return '1.0.0'; // fallback version
}

/**
 * Check if a file/directory should be excluded
 */
function shouldExclude(filePath) {
    const relativePath = path.relative(SOURCE_DIR, filePath);
    const fileName = path.basename(filePath);

    return EXCLUDE_PATTERNS.some(pattern => {
        // Check if it's a wildcard pattern
        if (pattern.includes('*')) {
            const regexPattern = pattern.replace(/\./g, '\\.').replace(/\*/g, '.*');
            const regex = new RegExp(`^${regexPattern}$`);
            return regex.test(fileName);
        }

        // Check if it's an exact match or starts with the pattern
        const parts = relativePath.split(path.sep);
        return parts.includes(pattern) || relativePath === pattern || fileName === pattern;
    });
}

/**
 * Create dist directory if it doesn't exist
 */
function ensureDistDir() {
    if (!fs.existsSync(DIST_DIR)) {
        fs.mkdirSync(DIST_DIR, { recursive: true });
        console.log('✓ Created dist directory');
    }
}

/**
 * Create ZIP archive
 */
function createZip(version) {
    return new Promise((resolve, reject) => {
        const zipFileName = `${PLUGIN_SLUG}-v${version}.zip`;
        const zipFilePath = path.join(DIST_DIR, zipFileName);

        // Create write stream
        const output = fs.createWriteStream(zipFilePath);
        const archive = archiver('zip', {
            zlib: { level: 9 } // Maximum compression
        });

        // Listen for archive events
        output.on('close', () => {
            const sizeInMB = (archive.pointer() / 1024 / 1024).toFixed(2);
            console.log(`✓ Created ${zipFileName} (${sizeInMB} MB)`);
            resolve(zipFilePath);
        });

        archive.on('error', (err) => {
            reject(err);
        });

        archive.on('warning', (err) => {
            if (err.code === 'ENOENT') {
                console.warn('Warning:', err.message);
            } else {
                reject(err);
            }
        });

        // Pipe archive to file
        archive.pipe(output);

        // Add files to archive
        console.log('Building plugin archive...');

        const files = getAllFiles(SOURCE_DIR);
        let addedCount = 0;

        files.forEach(file => {
            if (!shouldExclude(file)) {
                const relativePath = path.relative(SOURCE_DIR, file);
                const archivePath = path.join(PLUGIN_SLUG, relativePath);
                archive.file(file, { name: archivePath });
                addedCount++;
            }
        });

        console.log(`✓ Added ${addedCount} files to archive`);

        // Finalize the archive
        archive.finalize();
    });
}

/**
 * Get all files recursively
 */
function getAllFiles(dir, fileList = []) {
    const files = fs.readdirSync(dir);

    files.forEach(file => {
        const filePath = path.join(dir, file);
        const stat = fs.statSync(filePath);

        if (stat.isDirectory()) {
            if (!shouldExclude(filePath)) {
                getAllFiles(filePath, fileList);
            }
        } else {
            fileList.push(filePath);
        }
    });

    return fileList;
}

/**
 * Main build function
 */
async function build() {
    console.log('==========================================');
    console.log('  SL2 Plugin Build Script');
    console.log('==========================================\n');

    try {
        // Get version
        const version = getPluginVersion();
        console.log(`Plugin Version: ${version}\n`);

        // Ensure dist directory exists
        ensureDistDir();

        // Create ZIP
        const zipPath = await createZip(version);

        console.log('\n==========================================');
        console.log('✓ Build completed successfully!');
        console.log('==========================================');
        console.log(`\nPackage location: ${zipPath}`);
        console.log('\nYou can now install this ZIP file in any WordPress site.');

    } catch (error) {
        console.error('\n✗ Build failed:', error.message);
        process.exit(1);
    }
}

// Run build
build();
