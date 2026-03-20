module.exports = function ( grunt ) {
	'use strict';

	// Load all grunt tasks that match the 'grunt-*' pattern.
	require( 'matchdep' ).filterDev( 'grunt-*' ).forEach( grunt.loadNpmTasks );

	grunt.initConfig( {

		pkg: grunt.file.readJSON( 'package.json' ),

		// Validate JS files.
		jshint: {
			options: {
				jshintrc: '.jshintrc'
			},
			all: [
				'Gruntfile.js',
				'admin/js/**/*.js',
				'!admin/js/**/*.min.js',
				'public/js/**/*.js',
				'!public/js/**/*.min.js'
			]
		},

		// Minify JS.
		uglify: {
			admin: {
				files: {
					'admin/js/wem-admin.min.js': [ 'admin/js/wem-admin.js' ]
				}
			},
			public: {
				files: {
					'public/js/wem-public.min.js': [ 'public/js/wem-public.js' ]
				}
			}
		},

		// Minify CSS.
		cssmin: {
			admin: {
				files: {
					'admin/css/wem-admin.min.css': [ 'admin/css/wem-admin.css' ]
				}
			},
			public: {
				files: {
					'public/css/wem-public.min.css': [ 'public/css/wem-public.css' ]
				}
			}
		},

		// Watch for changes and re-run relevant tasks.
		watch: {
			js_admin: {
				files: [ 'admin/js/*.js', '!admin/js/*.min.js' ],
				tasks: [ 'jshint', 'uglify:admin' ]
			},
			js_public: {
				files: [ 'public/js/*.js', '!public/js/*.min.js' ],
				tasks: [ 'jshint', 'uglify:public' ]
			},
			css_admin: {
				files: [ 'admin/css/*.css', '!admin/css/*.min.css' ],
				tasks: [ 'cssmin:admin' ]
			},
			css_public: {
				files: [ 'public/css/*.css', '!public/css/*.min.css' ],
				tasks: [ 'cssmin:public' ]
			}
		},

		// Compile POT translation file.
		makepot: {
			target: {
				options: {
					domainPath: '/languages',
					mainFile: 'wem-event-manager.php',
					potFilename: 'wem-event-manager.pot',
					potHeaders: {
						poedit: true,
						'x-poedit-keywordslist': true
					},
					type: 'wp-plugin',
					updateTimestamp: true
				}
			}
		},

		// Clean generated files.
		clean: {
			build: [
				'admin/js/*.min.js',
				'public/js/*.min.js',
				'admin/css/*.min.css',
				'public/css/*.min.css'
			]
		}

	} );

	grunt.registerTask( 'default', [ 'jshint', 'uglify', 'cssmin' ] );
	grunt.registerTask( 'build',   [ 'clean', 'jshint', 'uglify', 'cssmin', 'makepot' ] );

};
