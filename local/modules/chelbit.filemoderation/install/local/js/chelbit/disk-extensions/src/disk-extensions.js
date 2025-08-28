import './style.css';

BX.ready(() => {
	console.log('disk-extensions');

	async function customizeTileGrid(gridObject) {
		let customIcons = await getCustomIcons(gridObject.items.map(item => item.id));

		let iconKeys = Object.keys(customIcons);
		gridObject.items.forEach(function(item) {
			if (iconKeys.includes(item.id)) {
				let customItem = customIcons[item.id];

				let icons = getIcons(customItem);

				if(icons.length > 0) {
					let block = getIconsTileGridBlock();
					icons.forEach(function(icon) {
						block.appendChild(icon);
					});
					item.item.container.appendChild(block);
				}
			}
		});
	}

	async function customizeGrid(grid) {
		if(!grid) return false;

		const gridRows = grid?.rows?.rows?.slice(2) ?? [];
		let customIcons = await getCustomIcons(gridRows.map(row => row?.node.dataset.id));

		let iconKeys = Object.keys(customIcons);
		let rows = grid?.rows?.rows?.slice(2) ?? [];
		rows.forEach((row) => {
			let iconElement = row?.node?.querySelector(".bx-disk-file-icon") ?? false;
			let docId = iconElement ? iconElement?.getAttribute('data-object-id') : false;
			if(!iconElement || !docId || !iconKeys.includes(docId))
				return;

			let customItem = customIcons[docId];
			let icons = getIcons(customItem);

			if(icons.length > 0) {
				let block = getIconsGridBlock();
				icons.forEach(function(icon) {
					block.appendChild(icon);
				});
				iconElement.appendChild(block);
			}
		});
	}

	function getCustomIcons(files) {
		return  BX.ajax.runAction('chelbit:filemoderation.docs.getCustomDocs', {
			data: {
				files
			}
		}).then(function(response) {
			return response.data ?? [];
		}, function(error) {
			console.error('Ошибка запроса к контроллеру chelbit:filemoderation.docs.getCustomDocs:', error);
		});
	}


	function bindCustomizationEvents() {
		BX.addCustomEvent("BX.TileGrid.Grid:redraw", function(grid) {
			if(grid instanceof BX.TileGrid.Grid && grid.renderTo.classList.contains('disk-tile-grid')) {
				customizeTileGrid(grid);
			}
		});

		BX.addCustomEvent("BX.TileGrid.Grid::ready", function(grid) {
			if(grid instanceof BX.TileGrid.Grid && grid.renderTo.classList.contains('disk-tile-grid')) {
				customizeTileGrid(grid);
			}

		});

		BX.addCustomEvent("Grid::ready", function(grid) {
			if(grid?.container?.parentElement?.parentElement?.classList?.contains('bx-disk-interface-filelist')) {
				customizeGrid(grid);
			}
		});

		BX.addCustomEvent("Grid::updated", function(grid) {
			if(grid?.container?.parentElement?.parentElement?.classList?.contains('bx-disk-interface-filelist')) {
				customizeGrid(grid);
			}
		});

	}

	bindCustomizationEvents();
});

function getIconsTileGridBlock() {
	return BX.create('div', {
		props: {
			className: getIconsTileGridBlockClass(),
			title: 'Файл проверен',
		},
	});
}

function getIconsGridBlock() {
	return BX.create('div', {
		props: {
			className: getIconsGridBlockClass(),
			title: 'Файл проверен',
		},
	});
}

function getIcons(iconArray) {
	let icons = [];
	if (iconArray?.greenCheck === true) {
		icons.push(BX.create('div', {
			props: {
				className: 'custom-icon green-check',
			}
		}));
	}
	if (iconArray?.doubleGreenCheck === true) {
		icons.push(BX.create('div', {
			props: {
				className: 'custom-icon double-green-check',
			}
		}));
	}

	return icons;
}

function getIconsTileGridBlockClass() {
	return 'custom-icons-tilegrid-block';
}

function getIconsGridBlockClass() {
	return 'custom-icons-grid-block';
}