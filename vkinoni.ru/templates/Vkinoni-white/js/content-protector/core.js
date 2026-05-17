"use strict";

!function(){
    function checkEruda() {
        return void 0 !== window.eruda && !!eruda._devTools ? eruda._devTools._isShow : false;
    }

    function disableRightClick(callback) {
        const descriptor = Object.getOwnPropertyDescriptor(HTMLElement.prototype, "oncontextmenu");
        if (descriptor && "function" === typeof descriptor.value) {
            HTMLElement.prototype.oncontextmenu = function() {
                return callback(), false;
            };
        }
        document.addEventListener("mousedown", function(event) {
            if (event.button === 2) {
                callback();
                event.preventDefault();
            }
        });
    }

    function disableTextSelection(callback) {
        if (void 0 !== document.body.onselectstart) {
            document.body.onselectstart = function() { return false; };
        } else if (void 0 !== document.body.style.MozUserSelect) {
            document.body.style.MozUserSelect = "none";
        } else if (void 0 !== document.body.style.webkitUserSelect) {
            document.body.style.webkitUserSelect = "none";
        } else {
            const style = document.createElement("style");
            style.type = "text/css";
            style.innerHTML = '*{user-select:none!important;-webkit-user-select:none!important;-moz-user-select:none!important;-ms-user-select:none!important}',
            document.head.appendChild(style);
        }
        document.onselectstart = function() { return false; };
        if ("undefined" === typeof window.chrome && navigator.userAgent.indexOf("Safari") >= 0 && navigator.userAgent.indexOf("Chrome") < 0) {
            document.documentElement.style.webkitTouchCallout = "none";
        }
    }

    function disableImageDragging(callback) {
        document.ondragstart = function() { return callback(), false; };
    }

    function blockShortcuts(callback, keys) {
        window.addEventListener("keydown", function(event) {
            if ((event.ctrlKey || event.metaKey) && event.which === keys) {
                callback();
                event.preventDefault();
            }
        });
    }

    function disableDevTools(callback) {
        hotkeys("f12,ctrl+shift+i,ctrl+shift+j,ctrl+shift+c,ctrl+shift+k,ctrl+shift+u,shift+f7,shift+f5,shift+f9,shift+f12,command+option+i,command+option+j,command+option+c,command+option+k,command+option+z,command+option+e", function(event) {
            event.preventDefault();
        });
        
        devtoolsDetector.addListener(function(isOpen) {
            if (isOpen) {
                try {
                    window.self !== window.top || callback();
                } catch (e) {
                    callback();
                }
            }
        });
        
        devtoolsDetector.launch();
    }

    function disableReaderMode(callback) {
        window.addEventListener("keydown", function(event) {
            if ((event.ctrlKey || event.metaKey) && event.shiftKey && event.keyCode === 82) {
                callback();
            }
        });
    }

    window.ContentProtector = {
        checkEruda: checkEruda,
        disableRightClick: disableRightClick,
        disableTextSelection: disableTextSelection,
        disableImageDragging: disableImageDragging,
        blockShortcuts: blockShortcuts,
        disableDevTools: disableDevTools,
        disableReaderMode: disableReaderMode
    };
}();