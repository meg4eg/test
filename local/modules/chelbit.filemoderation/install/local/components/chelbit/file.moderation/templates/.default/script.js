function checkFiles() {
    const grid = BX.Main.gridManager.getInstanceById(gridId);
    const rows = grid.getRows().getSelectedIds();

    BX.ajax.runComponentAction('chelbit:file.moderation', 'checkFiles', {
        mode: 'class',
        method: 'POST',
        data: {
            rows,
        }
    }).then(() => {
        BX.Main.gridManager.reload(gridId);
    }).catch(() => {
        BX.UI.Notification.Center.notify({
            content: "Возникла ошибка"
        });
    })
}

function returnToModerate(fileId) {
    BX.ajax.runComponentAction('chelbit:file.moderation', 'returnToModerate', {
        mode: 'class',
        method: 'POST',
        data: {
            fileId,
        }
    }).then(() => {
        BX.Main.gridManager.reload(gridId);
    }).catch(() => {
        BX.UI.Notification.Center.notify({
            content: "Возникла ошибка"
        });
    })
}

function fileChecked(fileId) {

    BX.ajax.runComponentAction('chelbit:file.moderation', 'fileChecked', {
        mode: 'class',
        method: 'POST',
        data: {
            fileId,
        }
    }).then(() => {
        BX.Main.gridManager.reload(gridId);
    }).catch(() => {
        BX.UI.Notification.Center.notify({
            content: "Возникла ошибка"
        });
    })
}

function fileCheckedLk(fileId) {

    BX.ajax.runComponentAction('chelbit:file.moderation', 'fileCheckedLk', {
        mode: 'class',
        method: 'POST',
        data: {
            fileId,
        }
    }).then(() => {
        BX.Main.gridManager.reload(gridId);
    }).catch(() => {
        BX.UI.Notification.Center.notify({
            content: "Возникла ошибка"
        });
    })
}

function createTask(fileId, fileName, fileCreatedBy) {
    const content = `
        <div class="ui-ctl ui-ctl-textarea">
            <textarea class="ui-ctl-element task-comment"></textarea>
        </div>
    `;

    const popup = BX.PopupWindowManager.create("popup-create-task", '', {
        content: content,
        width: 540, // ширина окна
        zIndex: 100, // z-index
        closeIcon: {
            opacity: 1
        },
        titleBar: 'Комментарий для задачи',
        closeByEsc: true, // закрытие окна по esc
        darkMode: false, // окно будет светлым или темным
        autoHide: false, // закрытие при клике вне окна
        draggable: true, // можно двигать или нет
        resizable: false, // можно ресайзить
        min_height: 100, // минимальная высота окна
        min_width: 100, // минимальная ширина окна
        lightShadow: true, // использовать светлую тень у окна
        overlay: { // объект со стилями фона
            backgroundColor: 'black',
            opacity: 900
        },
        buttons: [
            new BX.PopupWindowButton({
                text: 'Создать задачу', // текст кнопки
                id: 'save-btn', // идентификатор
                className: 'ui-btn ui-btn-success', // доп. классы
                events: {
                    click: function () {
                        const comment = document.querySelector('.task-comment').value

                        if (comment === "") {
                            return BX.UI.Notification.Center.notify({
                                content: "Необходимо заполнить поле комментарий"
                            });
                        }

                        BX.ajax.runComponentAction('chelbit:file.moderation', 'createTask', {
                            mode: 'class',
                            method: 'POST',
                            data: {
                                fileId,
                                fileName,
                                fileCreatedBy,
                                comment,
                            }
                        }).then(() => {
                            this.popupWindow.destroy()
                            BX.UI.Notification.Center.notify({
                                content: "Задача поставлена"
                            });
                            BX.Main.gridManager.reload(gridId);
                        }).catch(() => {
                            this.popupWindow.destroy()
                            BX.UI.Notification.Center.notify({
                                content: "Возникла ошибка"
                            });
                        })
                    }
                }
            }),
            new BX.PopupWindowButton({
                text: 'Отменить',
                id: 'copy-btn',
                className: 'ui-btn ui-btn-primary',
                events: {
                    click: function () {
                        this.popupWindow.destroy()
                    }
                }
            })
        ],

    });

    popup.show();

}