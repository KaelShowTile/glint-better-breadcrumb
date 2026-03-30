document.addEventListener('DOMContentLoaded', function() {
    
    // get dbbData data from wp_localize_script
    if (typeof dbbData === 'undefined') return;

    const breadcrumbSelector = dbbData.breadcrumbSelector;
    const linkSelector = dbbData.linkSelector;
    // Archive template functions 
    if (dbbData.isArchive) {
        document.body.addEventListener('click', function(e) {
            // check if the link is the target link
            console.log("start listening");
            const targetLink = e.target.closest(linkSelector);  
            console.log(targetLink);
            if (!targetLink) return;
            
            // 兼容 <a> 标签的 href 属性和 <button> 的 data-product_url 属性
            const targetUrl = targetLink.href || targetLink.getAttribute('data-product_url');
            if (!targetUrl) return;

            const breadcrumbContainer = document.querySelector(breadcrumbSelector);
            if (!breadcrumbContainer) return;

            // copy breadcrumb
            let clone = breadcrumbContainer.cloneNode(true);
            let anchors = clone.querySelectorAll('a');

            if (anchors.length > 0) {
                // Find the last link
                let lastAnchor = anchors[anchors.length - 1];
                
                // use Range API to extract the content of the last link
                let range = document.createRange();
                range.setStartAfter(lastAnchor);
                range.setEndAfter(clone.lastChild);
                let remainingContent = range.extractContents();

                // warp the content in a new <a> tag，link it to current Archive page
                let newLink = document.createElement('a');
                newLink.href = window.location.href; // URL of current archive page
                newLink.appendChild(remainingContent);
                
                clone.appendChild(newLink);
            }

            // saved the edited HTML to sessionStorage
            // add prefix and post url to the key, avoid from data error
            const storageKey = 'dbb_breadcrumb_' + targetUrl;
            const storageData = {
                html: clone.innerHTML,
                timestamp: Date.now()
            };
            
            try {
                sessionStorage.setItem(storageKey, JSON.stringify(storageData));
            } catch (err) {
                console.warn('Dynamic Breadcrumb: 无法写入 sessionStorage', err);
            }
        });
    }

    // Single post template function
    if (dbbData.isSingular) {
        const storageKey = 'dbb_breadcrumb_' + window.location.href;
        let storedData = sessionStorage.getItem(storageKey);

        if (storedData) {
            try {
                storedData = JSON.parse(storedData);
                
                // Add 2 hours expiration
                const isExpired = (Date.now() - storedData.timestamp) > (2 * 60 * 60 * 1000);

                if (!isExpired && storedData.html) {
                    const breadcrumbContainer = document.querySelector(breadcrumbSelector);
                    
                    if (breadcrumbContainer) {
                        let anchors = breadcrumbContainer.querySelectorAll('a');
                        
                        if (anchors.length > 0) {
                            // extract the name and seperator from current page
                            let lastAnchor = anchors[anchors.length - 1];
                            let range = document.createRange();
                            range.setStartAfter(lastAnchor);
                            range.setEndAfter(breadcrumbContainer.lastChild);
                            let productEndFragment = range.extractContents();

                            // group to make new breadcrumb and replace the old one
                            breadcrumbContainer.innerHTML = storedData.html;
                            breadcrumbContainer.appendChild(productEndFragment);
                        }
                    }
                }
            } catch (err) {
                console.warn('Dynamic Breadcrumb: 数据解析失败', err);
            }
            
            // Delete the session after everything done
            sessionStorage.removeItem(storageKey);
        }
    }
});
