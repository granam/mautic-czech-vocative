BUNDLE = GranamCzechVocativeBundle
CORE_VERSION = 1.0.3
CORE_DIR ?= var/core-$(CORE_VERSION)

include $(CORE_DIR)/tools/plugin.mk

var/core-$(CORE_VERSION)/tools/plugin.mk:
	git clone --quiet --depth 1 --branch $(CORE_VERSION) https://github.com/granam/mautic-vocative-core.git var/core-$(CORE_VERSION)

LIBRARY_SOURCE = $(CELL_DIR)/vendor/granam/czech-vocative
library::
	$(BUNDLE_LIBRARY) $(LIBRARY_SOURCE)/src 'Granam\CzechVocative' Library '$(BUNDLE_NAMESPACE)\Library' CzechName.php data
	cp $(LIBRARY_SOURCE)/LICENSE Library/
