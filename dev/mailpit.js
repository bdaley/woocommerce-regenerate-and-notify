const { execFileSync } = require( 'node:child_process' );
const fs = require( 'node:fs' );
const path = require( 'node:path' );

const action = process.argv[ 2 ];
if ( action !== 'start' && action !== 'stop' ) {
	console.error( 'Usage: node dev/mailpit.js start|stop' );
	process.exit( 1 );
}

async function main() {
	const status = JSON.parse( execFileSync( 'wp-env', [ 'status', '--json' ], { encoding: 'utf8' } ) );
	if ( status.runtime !== 'docker' || ! status.installPath ) {
		throw new Error( 'A running Docker-based wp-env is required.' );
	}

	const project = path.basename( status.installPath );
	if ( action === 'start' && typeof process.getuid === 'function' && process.getuid() !== 0 ) {
		const content = path.join( status.installPath, 'WordPress', 'wp-content' );
		const muPlugins = path.join( content, 'mu-plugins' );
		const placeholder = path.join( muPlugins, 'wran-local-mail.php' );
		if ( fs.existsSync( placeholder ) ) {
			const parent = fs.statSync( content );
			const directory = fs.lstatSync( muPlugins );
			const file = fs.lstatSync( placeholder );
			if (
				directory.isDirectory() && directory.uid === 0 &&
				parent.uid === process.getuid() && file.isFile() &&
				file.uid === 0 && file.size === 0 &&
				fs.readdirSync( muPlugins ).length === 1
			) {
				// Docker creates this empty bind-mount placeholder as root; allow wp-env to remove it later.
				execFileSync(
					'docker',
					[
						'compose', '--project-name', project,
						'--file', path.join( status.installPath, 'docker-compose.yml' ),
						'exec', '-T', '--user', 'root', 'wordpress',
						'chown', `${ parent.uid }:${ parent.gid }`, '/var/www/html/wp-content/mu-plugins',
					],
					{ stdio: 'inherit' }
				);
			}
		}
	}

	const networks = execFileSync(
		'docker',
		[
			'network', 'ls',
			'--filter', `label=com.docker.compose.project=${ project }`,
			'--filter', 'label=com.docker.compose.network=default',
			'--format', '{{.Name}}',
		],
		{ encoding: 'utf8' }
	).trim().split( '\n' ).filter( Boolean );
	if ( networks.length !== 1 ) {
		throw new Error( `Expected one wp-env network for ${ project }, found ${ networks.length }.` );
	}

	execFileSync(
		'docker',
		[
			'compose', '--project-name', `${ project }-mailpit`,
			'--file', path.join( __dirname, 'mailpit.compose.yml' ),
			...( action === 'start' ? [ 'up', '--detach', '--force-recreate' ] : [ 'stop' ] ),
		],
		{
			env: { ...process.env, WRAN_WP_ENV_NETWORK: networks[ 0 ] },
			stdio: 'inherit',
		}
	);
	if ( action === 'start' ) {
		let ready = false;
		for ( let attempt = 0; attempt < 20; attempt++ ) {
			try {
				const response = await fetch( 'http://127.0.0.1:8025/api/v1/info', { signal: AbortSignal.timeout( 1000 ) } );
				if ( response.ok ) {
					ready = true;
					break;
				}
			} catch ( error ) {
				if ( attempt === 19 ) {
					throw error;
				}
			}
			await new Promise( ( resolve ) => setTimeout( resolve, 500 ) );
		}
		if ( ! ready ) {
			throw new Error( 'Mailpit did not become ready at http://localhost:8025.' );
		}
		console.log( 'Mailpit inbox: http://localhost:8025' );
	}
}

main().catch( ( error ) => {
	console.error( `Mailpit ${ action } failed: ${ error.message }` );
	process.exit( 1 );
} );
