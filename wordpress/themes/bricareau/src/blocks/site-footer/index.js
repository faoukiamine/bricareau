import { registerServerBlock } from '../../shared/controls';
import metadata from './block.json';

registerServerBlock( metadata, [
	{
		title: 'Appel à l’action',
		fields: [
			{ key: 'ctaEyebrow', label: 'Surtitre', type: 'text' },
			{ key: 'ctaTitle', label: 'Titre', type: 'title' },
		],
	},
	{
		title: 'Marque',
		fields: [ { key: 'description', label: 'Description sous le logo', type: 'textarea' } ],
	},
	{
		title: 'Bas de page',
		fields: [
			{
				key: 'copyright',
				label: 'Mention de copyright',
				type: 'textarea',
				help: '{annee} est remplacé par l’année en cours.',
			},
		],
	},
] );
