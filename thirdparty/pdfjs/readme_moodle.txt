PDF.js 3.11.174, from the pdfjs-dist npm package.

To update:
1. npm pack pdfjs-dist@<version> and unpack it.
2. Copy package/build/pdf.min.js, package/build/pdf.worker.min.js and package/LICENSE here.
3. Update the version in thirdpartylibs.xml.

Version 3.x is used because it ships a UMD build that Moodle's RequireJS can load; 4.x and later are ES modules only.

Security: PDF.js before 4.2.67 is affected by CVE-2024-4367 (script execution from a crafted font) unless
isEvalSupported is false. amd/src/viewer.js always passes isEvalSupported: false; keep it that way.
